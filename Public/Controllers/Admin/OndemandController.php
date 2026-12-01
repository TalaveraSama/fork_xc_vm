<?php

namespace Yaxun\Public\Controllers\Admin;

/**
 * OndemandController — On-Demand сканер.
 *
 * @renders Views/admin/ondemand.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class OndemandController extends BaseAdminController {
    public function index() {
        $this->setTitle('On-Demand Scanner');
        $this->render('ondemand');
    }
}
