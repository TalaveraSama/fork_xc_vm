<?php

namespace Yaxun\Public\Controllers\Admin;

use Yaxun\Domain\Stream\CategoryService;

/**
 * RadioListController — список радиостанций.
 *
 * @renders Views/admin/radios.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class RadioListController extends BaseAdminController {
    public function index() {
        $this->requirePermission();

        $rCategories = CategoryService::getAllByType('radio');

        $this->setTitle('Radio Stations');
        $this->render('radios', compact('rCategories'));
    }
}
