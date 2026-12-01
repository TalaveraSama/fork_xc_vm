<?php

namespace Yaxun\Public\Controllers\Admin;

use Yaxun\Domain\Stream\CategoryService;

/**
 * SeriesListController — список сериалов.
 *
 * @renders Views/admin/series.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class SeriesListController extends BaseAdminController {
    public function index() {
        $this->requirePermission();

        $rCategories = CategoryService::getAllByType('series');

        $this->setTitle('TV Series');
        $this->render('series', compact('rCategories'));
    }
}
