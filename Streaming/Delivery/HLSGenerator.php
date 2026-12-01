<?php

namespace Yaxun\Streaming\Delivery;

use Yaxun\Core\Util\Encryption;

/**
 * HLSGenerator — h l s generator
 *
 * @package Yaxun_Streaming_Delivery
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Yaxun
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class HLSGenerator {
	public static function generateHLS($rSettings, $rM3U8, $rUsername, $rPassword, $rStreamID, $rUUID, $rIP, $rIsHMAC = null, $rIdentifier = '', $rVideoCodec = 'h264', $rOnDemand = 0, $rServerID = null, $rProxyID = null, $rLowLatency = false) {
		if (!file_exists($rM3U8)) {
			return false;
		}
		$rSource = file_get_contents($rM3U8);
		$rProxyPrefix = ($rProxyID ? '/' . md5($rProxyID . '_' . $rServerID . '_' . OPENSSL_EXTRA) : '');

		$rSignSegment = static function (string $rSegName) use ($rIsHMAC, $rIdentifier, $rUsername, $rPassword, $rIP, $rStreamID, $rUUID, $rVideoCodec, $rOnDemand, $rSettings, $rProxyPrefix): string {
			if ($rIsHMAC) {
				$rTok = Encryption::encrypt('HMAC#' . $rIsHMAC . '/' . $rIdentifier . '/' . $rIP . '/' . $rStreamID . '/' . $rSegName . '/' . $rUUID . '/' . SERVER_ID . '/' . $rVideoCodec . '/' . $rOnDemand, $rSettings['live_streaming_pass'], OPENSSL_EXTRA);
			} else {
				$rTok = Encryption::encrypt($rUsername . '/' . $rPassword . '/' . $rIP . '/' . $rStreamID . '/' . $rSegName . '/' . $rUUID . '/' . SERVER_ID . '/' . $rVideoCodec . '/' . $rOnDemand, $rSettings['live_streaming_pass'], OPENSSL_EXTRA);
			}
			if ($rSettings['allow_cdn_access']) {
				return $rProxyPrefix . '/hls/' . $rSegName . '?token=' . $rTok;
			}
			return $rProxyPrefix . '/hls/' . $rTok;
		};

		if ($rSettings['encrypt_hls'] && file_exists(STREAMS_PATH . $rStreamID . '_.iv')) {
			$rKeyToken = Encryption::encrypt($rIP . '/' . $rStreamID, $rSettings['live_streaming_pass'], OPENSSL_EXTRA);
			$rSource = "#EXTM3U\n#EXT-X-KEY:METHOD=AES-128,URI=\"" . $rProxyPrefix . '/key/' . $rKeyToken . "\",IV=0x" . bin2hex(file_get_contents(STREAMS_PATH . $rStreamID . '_.iv')) . "\n" . substr($rSource, 8, strlen($rSource) - 8);
		}

		// Sign #EXT-X-MAP, #EXT-X-PART, and #EXT-X-PRELOAD-HINT URI="..." attributes (LL-HLS / CMAF)
		if (preg_match_all('/#EXT-X-(?:MAP|PART|PRELOAD-HINT):[^\r\n]*?URI="([^"]+)"/', $rSource, $rUriMatches)) {
			foreach (array_unique($rUriMatches[1]) as $rUriSeg) {
				if (strpos($rUriSeg, '/hls/') !== false) {
					continue;
				}
				$rSource = str_replace('URI="' . $rUriSeg . '"', 'URI="' . $rSignSegment(basename($rUriSeg)) . '"', $rSource);
			}
		}

		if (preg_match_all('/^([^\r\n#]+?\.(?:ts|m4s))$/m', $rSource, $rMatches)) {
			foreach (array_unique($rMatches[1]) as $rMatch) {
				$rMatchTrim = trim($rMatch);
				$rSource = str_replace($rMatchTrim, $rSignSegment(basename($rMatchTrim)), $rSource);
			}

			if ($rLowLatency) {
				// Inject RFC 8216bis Low-Latency HLS Server Control & Independent Segments headers
				$rSource = preg_replace('/#EXT-X-VERSION:\d+/', '#EXT-X-VERSION:6', $rSource, 1, $rVerCount);
				$rLlHeaders = '';
				if ($rVerCount === 0) {
					$rLlHeaders .= "#EXT-X-VERSION:6\n";
				}
				if (strpos($rSource, '#EXT-X-SERVER-CONTROL:') === false) {
					$rLlHeaders .= "#EXT-X-SERVER-CONTROL:CAN-BLOCK-RELOAD=YES,HOLD-BACK=2.0,PART-HOLD-BACK=1.0\n";
				}
				if (strpos($rSource, '#EXT-X-INDEPENDENT-SEGMENTS') === false) {
					$rLlHeaders .= "#EXT-X-INDEPENDENT-SEGMENTS\n";
				}
				if ($rLlHeaders !== '') {
					$rSource = preg_replace('/^#EXTM3U\r?\n/', "#EXTM3U\n" . $rLlHeaders, $rSource, 1);
				}
			}

			return $rSource;
		}

		return false;
	}
}
