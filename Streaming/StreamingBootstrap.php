<?php

namespace Yaxun\Streaming;

use Yaxun\Core\Init\LegacyInitializer;

/**
 * StreamingBootstrap — streaming bootstrap
 *
 * @package Yaxun_Streaming
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class StreamingBootstrap {
	public static function bootstrap($rFilename, $rSettings) {
		$rProbeEndpoints = array('probe', 'player_api');
		$rDefaultEndpoints = array('live', 'thumb', 'subtitle', 'timeshift', 'vod', 'status');
		$rPrivilegedEndpoints = array('rtmp', 'portal');

		if (!in_array($rFilename, array_merge($rProbeEndpoints, $rDefaultEndpoints, $rPrivilegedEndpoints), true)) {
			return null;
		}

		require_once MAIN_HOME . 'Streaming/AsyncFileOperations.php';
		require_once MAIN_HOME . 'Core/Database/DatabaseHandler.php';

		$GLOBALS['rSettings'] = $rSettings;
		$GLOBALS['rAccess'] = $rFilename;
		LegacyInitializer::initStreaming();

		global $db;
		return $db;
	}
}
