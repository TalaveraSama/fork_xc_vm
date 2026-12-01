<?php

/**
 * Yaxun Application Configuration
 *
 * @package     Yaxun_Core_Config
 * @license     GNU Affero General Public License v3.0 (AGPL-3.0)
 * @link        https://github.com/TalaveraSama/fork_xc_vm
 *
 * This file contains application-level configuration constants,
 * including versioning, Git repositories, and feature flags.
 */

// ── Runtime Safety Flags ───────────────────────────────────────

// phpMiniAdmin — direct MySQL access from the admin panel. Disabled by default:
// it exposes raw database access, so enable it per-install only when needed.
define('DB_ACCESS_ENABLED', false); // Set to true to allow phpMiniAdmin access; false disables it

// Password phpMiniAdmin requires (on top of the admin session). Keep EMPTY in the
// repo — a committed password is public and protects nothing; set a strong one on
// the specific install. When empty, only local IPs (127.0.0.1/::1) may pass.
define('DB_ACCESS_PWD', ""); // Set a strong password to protect database access

// Forces error display on-screen regardless of the DB setting (debug_show_errors).
// Set to true locally for development; must be false in production.
define('DEV_MODE', false);

// ── Version & Git Configuration ────────────────────────────────

define('YAXUN_VERSION', '2.7.19');
if (!defined('XC_VM_VERSION')) {
    define('XC_VM_VERSION', YAXUN_VERSION);
}

define('GIT_OWNER',       'TalaveraSama');
define('GIT_REPO_MAIN',   'fork_xc_vm');
define('GIT_REPO_UPDATE', 'XC_VM_Update');
define('GIT_REPO_BIN',    'fork_xc_vm');
define('GIT_REPO_PROXY',  'XC_VM_Proxy');

// Every repository the panel fetches from is owned per-repo rather than by
// one shared constant, so each can be pointed at this fork independently.
// The panel and its bundled binaries must come from here: the in-panel
// updater would otherwise pull upstream's archive over the patches applied
// in this tree. GeoIP and the proxy node are data this fork adds nothing to,
// but they are mirrored too so that nothing the panel downloads at runtime
// depends on Vateron-Media staying reachable. Point any of these back at
// 'Vateron-Media' to fall back to upstream for that one repository.
define('GIT_OWNER_MAIN',   'TalaveraSama');
define('GIT_OWNER_BIN',    'TalaveraSama');
define('GIT_OWNER_UPDATE', 'TalaveraSama');
define('GIT_OWNER_PROXY',  'TalaveraSama');

// Pinned runtime release compatible with this 2.3.9-based panel (PHP 8.1 +
// xcvm_core.so + Debian 11 / Rocky 9 tarballs). Upstream XC_VM_Binaries
// >= 01102026 dropped xcvm_core.so and >= 21102026 upgraded PHP to 8.3.36.
define('COMPATIBLE_BINARIES_TAG', '29062026');

// ── Miscellaneous Settings ─────────────────────────────────────

define('MONITOR_CALLS', 3);          // Number of retry attempts for monitoring tasks
define('OPENSSL_EXTRA', 'fNiu3XD448xTDa27xoY4'); // Additional OpenSSL entropy/seed (review necessity)