<?php

namespace Yaxun\Public\Controllers\Admin;

use Yaxun\Core\Auth\SessionManager;

/**
 * AdminLogoutController — Уничтожение сессии + редирект на login.
 *
 * @renders (none — redirect only)
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class AdminLogoutController extends BaseAdminController {
	public function index() {
		SessionManager::clearContext('admin');
		$this->redirect('./login');
	}
}
