<?php

$rSessionTimeout = 60;

if (!defined('TMP_PATH')) {
	define('TMP_PATH', '/home/xc_vm/tmp/');
}

if (!defined('MAIN_HOME')) {
	define('MAIN_HOME', dirname(__DIR__, 3) . '/');
}
require_once MAIN_HOME . 'Core/Security/RequestSecurity.php';

\Yaxun\Core\Security\RequestSecurity::startSecureSession();

if (isset($_SESSION['hash'], $_SESSION['last_activity']) && $rSessionTimeout * 60 < time() - $_SESSION['last_activity']) {
	foreach (array('hash', 'ip', 'code', 'verify', 'last_activity') as $rKey) {
		unset($_SESSION[$rKey]);
	}

	\Yaxun\Core\Security\RequestSecurity::startSecureSession();
}

if (!isset($_SESSION['hash'])) {
	if (basename(__FILE__) == basename($_SERVER['SCRIPT_FILENAME'])) {
		echo json_encode(array('result' => false));

		exit();
	}

	if (!headers_sent()) {
		header('Location: ./login?referrer=' . urlencode(basename($_SERVER['REQUEST_URI'], '.php')));
	}

	exit();
}

if (basename(__FILE__) == basename($_SERVER['SCRIPT_FILENAME'])) {
	echo json_encode(array('result' => true));

	exit();
}

$_SESSION['last_activity'] = time();
session_write_close();
