<?php

namespace Yaxun\Domain\Stream;

use Yaxun\Core\Util\StreamUtils;

/**
 * UdpOutputService — Astra Cesbo-style per-NIC MPEG-TS UDP v2 CBR output builder
 * for WK2500 and hardware IP-to-QAM / ISDB-T / DVB-C / ATSC headend modulators.
 *
 * Supports:
 * - Selecting any Streaming / Edge Node and binding to a specific Ethernet NIC
 *   (e.g. eth1, eno2, ens192, bond0, VLANs, or explicit local IPv4) via localaddr
 *   (which sets both bind() and IP_MULTICAST_IF in FFmpeg's UDP socket).
 * - True Constant Bitrate (UDP v2 CBR) transport stream output:
 *   1) MPEG-TS 0x1FFF null-packet stuffing (-muxrate <bps>)
 *   2) ETSI TR 101 290 PSI/SI & PCR timing (-pcr_period 20, -pat_period 0.10, -sdt_period 0.50)
 *   3) 7x188-byte datagram framing (pkt_size=1316) with kernel-paced TX circular buffer
 *      (bitrate=<bps>&burst_bits=21056) to eliminate burst jitter on WK2500 buffers.
 *   4) Optional strict CBR video encoding (H.264 NAL-HRD CBR with AUD or MPEG-2 CBR)
 *      when upstream sources exhibit VBR spikes exceeding the target QAM/DVB muxrate.
 *
 * @package Yaxun_Domain_Stream
 * @copyright 2025-2026 Yaxun
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */
class UdpOutputService {

	private static bool $schemaChecked = false;

	public const MODES = [
		'cbr_v2'       => 'UDP v2 CBR — WK2500 (Copy + Null Stuffing)',
		'cbr_v2_h264'  => 'UDP v2 CBR Estricto — WK2500 (H.264 NAL-HRD CBR)',
		'cbr_v2_mpeg2' => 'UDP v2 CBR Estricto — WK2500 (MPEG-2 QAM/DVB)',
		'rtp_cbr'      => 'RTP MPEG-TS CBR v2',
		'udp_std'      => 'UDP Estándar (VBR)',
	];

	/**
	 * Self-healing schema check so upgrades or hot reloads work even before db:migrate runs.
	 */
	public static function ensureSchema($db): void {
		if (self::$schemaChecked || !is_object($db)) {
			return;
		}
		self::$schemaChecked = true;

		try {
			$db->query(
				"SELECT `column_name` FROM `information_schema`.`columns`
				 WHERE `table_schema` = (SELECT DATABASE())
				   AND `table_name` = 'streams'
				   AND `column_name` IN ('udp_push', 'llhls_enabled');"
			);
			$existing = [];
			foreach ($db->get_rows() ?: [] as $row) {
				$col = strtolower((string) ($row['column_name'] ?? $row['COLUMN_NAME'] ?? ''));
				if ($col !== '') {
					$existing[$col] = true;
				}
			}
			if (!isset($existing['llhls_enabled'])) {
				$db->query("ALTER TABLE `streams` ADD COLUMN `llhls_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `rtmp_output`;");
			}
			if (!isset($existing['udp_push'])) {
				$db->query("ALTER TABLE `streams` ADD COLUMN `udp_push` MEDIUMTEXT DEFAULT NULL AFTER `external_push`;");
			}

			$db->query("SELECT `access_output_id` FROM `output_formats` WHERE `output_key` = 'llhls' LIMIT 1;");
			if ($db->num_rows() === 0) {
				$db->query("INSERT IGNORE INTO `output_formats` (`output_name`, `output_key`, `output_ext`) VALUES ('LL-HLS', 'llhls', 'llhls');");
				if (defined('CACHE_TMP_PATH') && file_exists(CACHE_TMP_PATH . 'output_formats')) {
					@unlink(CACHE_TMP_PATH . 'output_formats');
				}
			}
		} catch (\Throwable $e) {
			// Ignore schema probe errors on read-only / restricted contexts.
		}
	}

	/**
	 * Parse an Astra Cesbo style output URL such as:
	 *   udp://eth1@239.1.1.1:1234#cbr=5000&pnr=1&tsid=1&ttl=16
	 *   udp://10.10.20.1@239.1.1.1:1234
	 *   rtp://eno2@239.1.1.10:5004
	 */
	public static function parseAstraUrl(string $raw): ?array {
		$raw = trim($raw);
		if ($raw === '') {
			return null;
		}

		$fragment = '';
		if (($hashPos = strpos($raw, '#')) !== false) {
			$fragment = substr($raw, $hashPos + 1);
			$raw = substr($raw, 0, $hashPos);
		}

		$query = '';
		if (($qPos = strpos($raw, '?')) !== false) {
			$query = substr($raw, $qPos + 1);
			$raw = substr($raw, 0, $qPos);
		}

		$proto = 'udp';
		if (preg_match('#^(udp|rtp)://(.*)$#i', $raw, $m)) {
			$proto = strtolower($m[1]);
			$rest = $m[2];
		} else {
			$rest = $raw;
		}

		$interface = 'auto';
		if (($atPos = strpos($rest, '@')) !== false) {
			$ifaceCandidate = trim(substr($rest, 0, $atPos));
			$rest = substr($rest, $atPos + 1);
			if ($ifaceCandidate !== '') {
				$interface = self::sanitizeInterface($ifaceCandidate);
			}
		}

		$rest = trim($rest, '/ ');
		if (!preg_match('/^([0-9]{1,3}(?:\.[0-9]{1,3}){3}):([0-9]{1,5})$/', $rest, $hp)) {
			return null;
		}

		$ip = $hp[1];
		$port = intval($hp[2]);
		if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || $port < 1 || $port > 65535) {
			return null;
		}

		$params = [];
		if ($query !== '') {
			parse_str($query, $qParams);
			if (is_array($qParams)) {
				$params = array_merge($params, $qParams);
			}
		}
		if ($fragment !== '') {
			$fragNorm = str_replace(';', '&', $fragment);
			foreach (explode('&', $fragNorm) as $part) {
				$part = trim($part);
				if ($part === '') {
					continue;
				}
				if (strpos($part, '=') !== false) {
					[$k, $v] = explode('=', $part, 2);
					$params[strtolower(trim($k))] = trim($v);
				} else {
					$params[strtolower($part)] = '1';
				}
			}
		}

		$mode = ($proto === 'rtp') ? 'rtp_cbr' : 'cbr_v2';
		if (!empty($params['mode']) && isset(self::MODES[$params['mode']])) {
			$mode = $params['mode'];
		} elseif (isset($params['vbr']) && $params['vbr'] === '1') {
			$mode = 'udp_std';
		}

		$cbrKbps = 5000;
		if (isset($params['cbr']) && is_numeric($params['cbr'])) {
			$val = floatval($params['cbr']);
			// In Astra Cesbo, small values like cbr=5 mean 5 Mbps (5000 kbps), while >= 300 is kbps.
			$cbrKbps = ($val > 0 && $val < 200) ? intval(round($val * 1000)) : intval($val);
		} elseif (isset($params['muxrate']) && is_numeric($params['muxrate'])) {
			$val = intval($params['muxrate']);
			$cbrKbps = ($val >= 300000) ? intval(round($val / 1000)) : $val;
		}

		if (!empty($params['localaddr']) && filter_var($params['localaddr'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
			$interface = $params['localaddr'];
		}

		return [
			'interface'    => $interface,
			'ip'           => $ip,
			'port'         => $port,
			'mode'         => $mode,
			'muxrate_kbps' => max(0, min(150000, $cbrKbps)),
			'pkt_size'     => isset($params['pkt_size']) ? self::sanitizePktSize(intval($params['pkt_size'])) : 1316,
			'ttl'          => isset($params['ttl']) ? max(1, min(255, intval($params['ttl']))) : 16,
			'pcr_period'   => isset($params['pcr_period']) ? max(10, min(40, intval($params['pcr_period']))) : 20,
			'service_id'   => isset($params['pnr']) ? max(1, min(65535, intval($params['pnr']))) : (isset($params['service_id']) ? max(1, min(65535, intval($params['service_id']))) : 1),
			'tsid'         => isset($params['tsid']) ? max(1, min(65535, intval($params['tsid']))) : 1,
			'pmt_pid'      => isset($params['pmt_pid']) ? max(16, min(7936, intval($params['pmt_pid']))) : 4096,
			'start_pid'    => isset($params['start_pid']) ? max(32, min(3840, intval($params['start_pid']))) : 256,
			'audio_kbps'   => isset($params['audio_kbps']) ? max(64, min(640, intval($params['audio_kbps']))) : 192,
			'service_name' => isset($params['name']) ? substr(trim((string) $params['name']), 0, 64) : '',
			'enabled'      => 1,
		];
	}

	/**
	 * Format an output entry as a canonical Astra Cesbo output URI.
	 */
	public static function formatAstraUrl(array $entry): string {
		$proto = (($entry['mode'] ?? 'cbr_v2') === 'rtp_cbr') ? 'rtp' : 'udp';
		$iface = trim((string) ($entry['interface'] ?? 'auto'));
		$prefix = ($iface !== '' && $iface !== 'auto') ? ($iface . '@') : '';
		$ip = $entry['ip'] ?? '';
		$port = intval($entry['port'] ?? 1234);
		$url = $proto . '://' . $prefix . $ip . ':' . $port;

		$frag = [];
		if (($entry['mode'] ?? 'cbr_v2') !== 'udp_std') {
			$frag[] = 'cbr=' . intval($entry['muxrate_kbps'] ?? 5000);
			$frag[] = 'sync';
		}
		if (!empty($entry['service_id']) && intval($entry['service_id']) !== 1) {
			$frag[] = 'pnr=' . intval($entry['service_id']);
		}
		if (!empty($entry['tsid']) && intval($entry['tsid']) !== 1) {
			$frag[] = 'tsid=' . intval($entry['tsid']);
		}
		if (!empty($entry['ttl']) && intval($entry['ttl']) !== 16) {
			$frag[] = 'ttl=' . intval($entry['ttl']);
		}
		if (!empty($frag)) {
			$url .= '#' . implode('&', $frag);
		}
		return $url;
	}

	/**
	 * Normalize raw JSON or array from Admin Stream / Created Channel form into
	 * `{ "<server_id>": [ { ...sanitized output... }, ... ] }`.
	 */
	public static function normalizeUdpPush($rawInput): array {
		if (is_string($rawInput)) {
			$decoded = json_decode($rawInput, true);
		} elseif (is_array($rawInput)) {
			$decoded = $rawInput;
		} else {
			return [];
		}

		if (!is_array($decoded) || empty($decoded)) {
			return [];
		}

		$result = [];
		foreach ($decoded as $key => $items) {
			if (!is_array($items)) {
				continue;
			}
			// Support both server-keyed map { "1": [ {...} ] } and flat list [ { "server_id": 1, ... } ]
			if (isset($items['ip']) || isset($items['astra_url'])) {
				$serverId = intval($items['server_id'] ?? $key);
				$list = [$items];
			} else {
				$serverId = intval($key);
				$list = $items;
			}

			if ($serverId <= 0) {
				continue;
			}

			foreach ($list as $rawEntry) {
				$clean = self::sanitizeEntry($rawEntry);
				if ($clean !== null) {
					$result[$serverId][] = $clean;
				}
			}
		}

		return $result;
	}

	public static function sanitizeEntry($rawEntry): ?array {
		if (is_string($rawEntry)) {
			$parsed = self::parseAstraUrl($rawEntry);
			if (!$parsed) {
				return null;
			}
			$parsed['astra_url'] = self::formatAstraUrl($parsed);
			return $parsed;
		}

		if (!is_array($rawEntry)) {
			return null;
		}

		// If the user pasted a full Astra URL into the IP/target box, parse it first
		$rawTarget = trim((string) ($rawEntry['ip'] ?? $rawEntry['astra_url'] ?? ''));
		if (strpos($rawTarget, '://') !== false || strpos($rawTarget, '@') !== false || preg_match('/:[0-9]{1,5}/', $rawTarget)) {
			$parsed = self::parseAstraUrl($rawTarget);
			if ($parsed) {
				foreach (['interface', 'mode', 'muxrate_kbps', 'pkt_size', 'ttl', 'pcr_period', 'service_id', 'tsid', 'pmt_pid', 'start_pid', 'audio_kbps', 'service_name'] as $overrideKey) {
					if (isset($rawEntry[$overrideKey]) && $rawEntry[$overrideKey] !== '' && !($overrideKey === 'interface' && $rawEntry[$overrideKey] === 'auto' && $parsed['interface'] !== 'auto')) {
						$parsed[$overrideKey] = $rawEntry[$overrideKey];
					}
				}
				$rawEntry = array_merge($rawEntry, $parsed);
			}
		}

		$ip = trim((string) ($rawEntry['ip'] ?? ''));
		$port = intval($rawEntry['port'] ?? 0);
		if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || $port < 1 || $port > 65535) {
			return null;
		}

		$mode = (string) ($rawEntry['mode'] ?? 'cbr_v2');
		if (!isset(self::MODES[$mode])) {
			$mode = 'cbr_v2';
		}

		$muxrateKbps = isset($rawEntry['muxrate_kbps']) && $rawEntry['muxrate_kbps'] !== ''
			? max(0, min(150000, intval($rawEntry['muxrate_kbps'])))
			: 5000;

		$entry = [
			'enabled'      => (!isset($rawEntry['enabled']) || !empty($rawEntry['enabled'])) ? 1 : 0,
			'interface'    => self::sanitizeInterface((string) ($rawEntry['interface'] ?? 'auto')),
			'ip'           => $ip,
			'port'         => $port,
			'mode'         => $mode,
			'muxrate_kbps' => $muxrateKbps,
			'pkt_size'     => self::sanitizePktSize(intval($rawEntry['pkt_size'] ?? 1316)),
			'ttl'          => max(1, min(255, intval($rawEntry['ttl'] ?? 16))),
			'pcr_period'   => max(10, min(40, intval($rawEntry['pcr_period'] ?? 20))),
			'service_id'   => max(1, min(65535, intval($rawEntry['service_id'] ?? 1))),
			'tsid'         => max(1, min(65535, intval($rawEntry['tsid'] ?? 1))),
			'pmt_pid'      => max(16, min(7936, intval($rawEntry['pmt_pid'] ?? 4096))),
			'start_pid'    => max(32, min(3840, intval($rawEntry['start_pid'] ?? 256))),
			'audio_kbps'   => max(64, min(640, intval($rawEntry['audio_kbps'] ?? 192))),
			'service_name' => substr(preg_replace('/[\r\n\t"]+/', ' ', trim((string) ($rawEntry['service_name'] ?? ''))), 0, 64),
		];
		$entry['astra_url'] = self::formatAstraUrl($entry);

		return $entry;
	}

	public static function sanitizeInterface(string $iface): string {
		$iface = trim($iface);
		if ($iface === '' || strtolower($iface) === 'auto') {
			return 'auto';
		}
		if (filter_var($iface, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
			return $iface;
		}
		if (preg_match('/^[a-zA-Z0-9_.:-]{1,32}$/', $iface)) {
			return $iface;
		}
		return 'auto';
	}

	private static function sanitizePktSize(int $pktSize): int {
		if ($pktSize <= 0) {
			return 1316;
		}
		$packets = max(1, min(7, intval(round($pktSize / 188))));
		return $packets * 188;
	}

	/**
	 * Resolve a configured Ethernet interface name or IPv4 on the current node
	 * into its primary IPv4 address for FFmpeg's `localaddr=` bind + IP_MULTICAST_IF.
	 */
	public static function resolveInterfaceIp(string $interface, ?array $serverRow = null): ?string {
		$interface = self::sanitizeInterface($interface);
		if ($interface === 'auto' || $interface === '') {
			return null;
		}
		if ($interface === 'server_ip' && !empty($serverRow['server_ip']) && filter_var($serverRow['server_ip'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
			return $serverRow['server_ip'];
		}
		if ($interface === 'private_ip' && !empty($serverRow['private_ip']) && filter_var($serverRow['private_ip'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
			return $serverRow['private_ip'];
		}
		if (filter_var($interface, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
			return $interface;
		}

		// 1. Live OS lookup on this node (iproute2)
		foreach (['/sbin/ip', '/usr/sbin/ip', '/bin/ip', 'ip'] as $ipBin) {
			$cmd = $ipBin . ' -4 -o addr show dev ' . escapeshellarg($interface) . ' 2>/dev/null';
			$out = @shell_exec($cmd);
			if (is_string($out) && preg_match('/\binet\s+([0-9]{1,3}(?:\.[0-9]{1,3}){3})\b/', $out, $m)) {
				if (filter_var($m[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
					return $m[1];
				}
			}
		}

		// 2. Fallback: ifconfig
		$ifOut = @shell_exec('/sbin/ifconfig ' . escapeshellarg($interface) . ' 2>/dev/null || ifconfig ' . escapeshellarg($interface) . ' 2>/dev/null');
		if (is_string($ifOut) && preg_match('/\binet(?:\s+addr:|\s+)([0-9]{1,3}(?:\.[0-9]{1,3}){3})\b/', $ifOut, $m)) {
			if (filter_var($m[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
				return $m[1];
			}
		}

		// 3. Fallback: cached watchdog interface_details on serverRow
		$details = $serverRow['watchdog']['interface_details'][$interface]['ips'][0] ?? null;
		if (is_string($details) && filter_var($details, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
			return $details;
		}

		return null;
	}

	/**
	 * Return active UDP output entries configured for a specific server ID.
	 */
	public static function getActiveForServer(array $streamInfo, int $serverId): array {
		$raw = $streamInfo['udp_push'] ?? '';
		if (empty($raw)) {
			return [];
		}
		$normalized = self::normalizeUdpPush($raw);
		if (empty($normalized[$serverId])) {
			return [];
		}
		return array_values(array_filter($normalized[$serverId], static function (array $e): bool {
			return !empty($e['enabled']);
		}));
	}

	/**
	 * Whether an Edge Node (`parent_id > 0`) must run FFmpeg (`startStream`)
	 * instead of `php_loopback` so that UDP v2 CBR, external RTMP push, local RTMP,
	 * or LL-HLS outputs are produced on that Edge Node.
	 */
	public static function serverNeedsFfmpegOnEdge(array $streamInfo, int $serverId): bool {
		if (!empty(self::getActiveForServer($streamInfo, $serverId))) {
			return true;
		}
		if (!empty($streamInfo['llhls_enabled'])) {
			return true;
		}
		if (!empty($streamInfo['rtmp_output'])) {
			return true;
		}
		$extPush = json_decode((string) ($streamInfo['external_push'] ?? ''), true);
		if (is_array($extPush) && !empty($extPush[$serverId])) {
			return true;
		}
		return false;
	}

	/**
	 * Build complete FFmpeg output argument strings for all active UDP outputs on `$serverId`.
	 *
	 * @param array  $streamInfo     `streams` row.
	 * @param int    $serverId       Executing node ID (`SERVER_ID`).
	 * @param array  $servers        Server map from `ServerRepository::getAll()`.
	 * @param array  $ffprobe        Parsed ffprobe metadata.
	 * @param string $mapPlaceholder `{MAP}` placeholder or explicit `-map` string.
	 * @param array  $transcodeAttrs Resolved stream transcode attributes for copy/profile mode.
	 * @return string[] Complete FFmpeg output segments.
	 */
	public static function buildFfmpegOutputsForServer(
		array $streamInfo,
		int $serverId,
		array $servers,
		array $ffprobe,
		string $mapPlaceholder,
		array $transcodeAttrs
	): array {
		$entries = self::getActiveForServer($streamInfo, $serverId);
		if (empty($entries)) {
			return [];
		}

		$serverRow = $servers[$serverId] ?? null;
		$defaultName = trim((string) ($streamInfo['stream_display_name'] ?? ('Channel ' . intval($streamInfo['id'] ?? 1))));
		$probedBitrate = intval($ffprobe['bitrate'] ?? ($ffprobe['format']['bit_rate'] ?? 0));

		$commands = [];
		foreach ($entries as $entry) {
			$mode = $entry['mode'];
			$pktSize = intval($entry['pkt_size'] ?: 1316);
			$ttl = intval($entry['ttl'] ?: 16);
			$muxrateKbps = intval($entry['muxrate_kbps']);
			if ($muxrateKbps <= 0) {
				if ($probedBitrate > 0) {
					// 25% TS + null-stuffing headroom rounded up to nearest 100 kbps, minimum 3500 kbps
					$muxrateBps = max(3500000, intval(ceil(($probedBitrate * 1.25) / 100000) * 100000));
					$muxrateKbps = intval($muxrateBps / 1000);
				} else {
					$muxrateKbps = 5000;
					$muxrateBps = 5000000;
				}
			} else {
				$muxrateBps = $muxrateKbps * 1000;
			}

			$localIp = self::resolveInterfaceIp($entry['interface'], $serverRow);
			$serviceName = ($entry['service_name'] !== '') ? $entry['service_name'] : $defaultName;
			$safeServiceName = escapeshellarg($serviceName !== '' ? $serviceName : 'Yaxun');

			// Codec portion
			if ($mode === 'cbr_v2_h264') {
				$audioKbps = intval($entry['audio_kbps'] ?: 192);
				$videoKbps = max(300, intval(floor($muxrateKbps * 0.86)) - $audioKbps);
				$bufKbps = max(300, intval(round($videoKbps * 0.5)));
				$codecArgs = '-c:v libx264 -preset veryfast -tune zerolatency -profile:v main -pix_fmt yuv420p'
					. ' -b:v ' . $videoKbps . 'k -minrate ' . $videoKbps . 'k -maxrate ' . $videoKbps . 'k -bufsize ' . $bufKbps . 'k'
					. ' -x264-params "nal-hrd=cbr:force-cfr=1:aud=1" -g 50 -sc_threshold 0'
					. ' -c:a mp2 -b:a ' . $audioKbps . 'k -ar 48000 -ac 2 -sn';
			} elseif ($mode === 'cbr_v2_mpeg2') {
				$audioKbps = intval($entry['audio_kbps'] ?: 192);
				$videoKbps = max(500, intval(floor($muxrateKbps * 0.86)) - $audioKbps);
				$bufKbps = max(500, intval(round($videoKbps * 0.5)));
				$codecArgs = '-c:v mpeg2video -pix_fmt yuv420p'
					. ' -b:v ' . $videoKbps . 'k -minrate ' . $videoKbps . 'k -maxrate ' . $videoKbps . 'k -bufsize ' . $bufKbps . 'k'
					. ' -g 15 -bf 2'
					. ' -c:a mp2 -b:a ' . $audioKbps . 'k -ar 48000 -ac 2 -sn';
			} else {
				$gpuPrefix = isset($transcodeAttrs['gpu']) ? ('-gpu ' . intval($transcodeAttrs['gpu']['device']) . ' ') : '';
				$parsedTranscode = StreamUtils::parseTranscode($transcodeAttrs);
				$codecArgs = $gpuPrefix . (!empty($parsedTranscode) ? implode(' ', $parsedTranscode) : '-c:v copy -c:a copy -sn');
			}

			// DVB / WK2500 MPEG-TS muxer flags
			$tsMuxArgs = '-mpegts_transport_stream_id ' . intval($entry['tsid'])
				. ' -mpegts_original_network_id 1'
				. ' -mpegts_service_id ' . intval($entry['service_id'])
				. ' -mpegts_pmt_start_pid ' . intval($entry['pmt_pid'])
				. ' -mpegts_start_pid ' . intval($entry['start_pid'])
				. ' -metadata service_provider="Yaxun"'
				. ' -metadata service_name=' . $safeServiceName;

			$query = ['pkt_size=' . $pktSize];
			if ($localIp !== null) {
				$query[] = 'localaddr=' . $localIp;
			}
			$query[] = 'ttl=' . $ttl;

			if ($mode === 'udp_std') {
				$query[] = 'buffer_size=4194304';
				$targetUrl = 'udp://' . $entry['ip'] . ':' . intval($entry['port']) . '?' . implode('&', $query);
				$commands[] = $codecArgs . ' ' . $mapPlaceholder . ' ' . $tsMuxArgs
					. ' -mpegts_flags +pat_pmt_at_frames -max_interleave_delta 0 -flush_packets 1 -f mpegts '
					. escapeshellarg($targetUrl) . ' ';
			} elseif ($mode === 'rtp_cbr') {
				$burstBits = $pktSize * 8 * 2;
				$query[] = 'bitrate=' . $muxrateBps;
				$query[] = 'burst_bits=' . $burstBits;
				$query[] = 'buffer_size=4194304';
				$targetUrl = 'rtp://' . $entry['ip'] . ':' . intval($entry['port']) . '?' . implode('&', $query);
				$commands[] = $codecArgs . ' ' . $mapPlaceholder . ' ' . $tsMuxArgs
					. ' -muxrate ' . $muxrateBps
					. ' -pcr_period ' . intval($entry['pcr_period'])
					. ' -pat_period 0.10 -sdt_period 0.50'
					. ' -mpegts_flags +pat_pmt_at_frames+nit -max_interleave_delta 0 -flush_packets 1 -f rtp_mpegts '
					. escapeshellarg($targetUrl) . ' ';
			} else {
				// UDP v2 CBR (WK2500 Constant Bitrate: MPEG-TS 0x1FFF null-stuffing + kernel TX pacing)
				$burstBits = $pktSize * 8 * 2; // 21056 bits = 2x1316B datagrams max micro-burst
				$query[] = 'bitrate=' . $muxrateBps;
				$query[] = 'burst_bits=' . $burstBits;
				$query[] = 'fifo_size=28672';
				$query[] = 'buffer_size=4194304';
				$targetUrl = 'udp://' . $entry['ip'] . ':' . intval($entry['port']) . '?' . implode('&', $query);
				$commands[] = $codecArgs . ' ' . $mapPlaceholder . ' ' . $tsMuxArgs
					. ' -muxrate ' . $muxrateBps
					. ' -pcr_period ' . intval($entry['pcr_period'])
					. ' -pat_period 0.10 -sdt_period 0.50'
					. ' -mpegts_flags +pat_pmt_at_frames+nit -max_interleave_delta 0 -flush_packets 1 -f mpegts '
					. escapeshellarg($targetUrl) . ' ';
			}
		}

		return $commands;
	}

	/**
	 * Build a map of `{ server_id => [ { name, label, ips, speed, operstate } ] }`
	 * for populating the Ethernet NIC dropdown in Stream / Channel editors.
	 */
	public static function buildServerInterfacesMap(array $servers, array $localInterfaces = []): array {
		$map = [];
		foreach ($servers as $sid => $srv) {
			$sid = intval($sid);
			$list = [];
			$list[] = [
				'id'   => 'auto',
				'text' => 'Auto (Tabla de rutas del sistema)',
			];
			if (!empty($srv['server_ip'])) {
				$list[] = [
					'id'   => $srv['server_ip'],
					'text' => 'IP Pública Servidor (' . $srv['server_ip'] . ')',
				];
			}
			if (!empty($srv['private_ip'])) {
				$list[] = [
					'id'   => $srv['private_ip'],
					'text' => 'IP Privada Servidor (' . $srv['private_ip'] . ')',
				];
			}

			$watchdog = is_array($srv['watchdog'] ?? null)
				? $srv['watchdog']
				: (json_decode((string) ($srv['watchdog_data'] ?? ''), true) ?: []);

			$details = ($definedLocal = (defined('SERVER_ID') && intval(SERVER_ID) === $sid && !empty($localInterfaces)))
				? $localInterfaces
				: ($watchdog['interface_details'] ?? []);

			$seen = [];
			if (is_array($details) && !empty($details)) {
				foreach ($details as $ifName => $info) {
					$ifName = self::sanitizeInterface((string) $ifName);
					if ($ifName === 'auto' || isset($seen[$ifName])) {
						continue;
					}
					$seen[$ifName] = true;
					$ips = !empty($info['ips']) && is_array($info['ips']) ? implode(', ', $info['ips']) : 'sin IPv4';
					$speed = !empty($info['speed']) && intval($info['speed']) > 0 ? (' · ' . intval($info['speed']) . ' Mbps') : '';
					$state = !empty($info['operstate']) ? (' · ' . strtoupper((string) $info['operstate'])) : '';
					$list[] = [
						'id'   => $ifName,
						'text' => $ifName . ' (' . $ips . $speed . $state . ')',
					];
				}
			} elseif (!empty($watchdog['interfaces']) && is_array($watchdog['interfaces'])) {
				foreach ($watchdog['interfaces'] as $ifName) {
					$ifName = self::sanitizeInterface((string) $ifName);
					if ($ifName === 'auto' || isset($seen[$ifName])) {
						continue;
					}
					$seen[$ifName] = true;
					$list[] = [
						'id'   => $ifName,
						'text' => $ifName,
					];
				}
			}

			$map[$sid] = $list;
		}
		return $map;
	}
}
