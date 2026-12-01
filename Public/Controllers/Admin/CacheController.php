<?php

namespace Yaxun\Public\Controllers\Admin;

use Yaxun\Core\Config\SettingsManager;
use Yaxun\Core\Config\SettingsRepository;

/**
 * CacheController — Cache & \Redis Settings.
 *
 * @renders Views/admin/cache.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class CacheController extends BaseAdminController {
    public function index() {
        $this->requirePermission();

        SettingsManager::set(SettingsRepository::getAll(true));
        $GLOBALS['rSettings'] = SettingsManager::getAll();

        $this->setTitle('Cache & \Redis Settings');
        $this->render('cache');
    }
}
