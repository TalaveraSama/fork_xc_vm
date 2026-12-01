<?php

namespace Yaxun\Public\Controllers\Admin;

/**
 * QuickToolsController — Quick Tools.
 *
 * @renders Views/admin/quick_tools.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class QuickToolsController extends BaseAdminController {
    public function index() {
        $this->requirePermission();
        $this->setTitle('Quick Tools');
        $this->render('quick_tools');
    }
}
