<?php

namespace Yaxun\Public\Controllers\Admin;

use Yaxun\Domain\Security\BlocklistService;

/**
 * IspEditController — add/edit blocked ISP.
 *
 * Route: GET /admin/isp → index()
 *
 * @renders Views/admin/isp.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class IspEditController extends BaseAdminController {
    public function index() {
        $this->requirePermission();

        $rISPArr = null;
        $id = $this->input('id');
        if ($id !== null) {
            $rISPArr = BlocklistService::getISPById($id);
        }

        $this->setTitle('Blocked ISP');
        $this->render('isp', compact('rISPArr'));
    }
}
