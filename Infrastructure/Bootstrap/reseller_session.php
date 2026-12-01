<?php
/**
 * Reseller session bootstrap.
 *
 * Extracted from reseller/session.php for Front Controller use.
 * Manages reseller session lifecycle: timeout, login redirect, heartbeat.
 *
 * Session keys: 'reseller' (user ID), 'rip', 'rcode', 'rverify', 'rlast_activity'
 *
 * @package Yaxun_Infrastructure_Bootstrap
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

$rSessionTimeout = 60;

if (!defined('TMP_PATH')) {
	define('TMP_PATH', '/home/xc_vm/tmp/');
}

\Yaxun\Core\Security\RequestSecurity::startSecureSession();

// Expire session after timeout
if (isset($_SESSION['reseller'], $_SESSION['rlast_activity'])
    && ($rSessionTimeout * 60) < (time() - $_SESSION['rlast_activity'])) {
	foreach (['reseller', 'rip', 'rcode', 'rverify', 'rlast_activity'] as $rKey) {
		unset($_SESSION[$rKey]);
	}

	\Yaxun\Core\Security\RequestSecurity::startSecureSession();
}

// Not logged in → redirect to login (unless this is a direct session check via FC)
if (!isset($_SESSION['reseller'])) {
	// FC handles login/index pages via noBootstrapPages — this code runs only
	// for authenticated pages. Redirect to login with referrer.
	$referrer = defined('PAGE_NAME') ? PAGE_NAME : basename($_SERVER['REQUEST_URI'] ?? '', '.php');
	header('Location: login?referrer=' . urlencode($referrer));
	exit();
}

$_SESSION['rlast_activity'] = time();
session_write_close();
