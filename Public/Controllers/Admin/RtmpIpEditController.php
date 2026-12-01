<?php

namespace Yaxun\Public\Controllers\Admin;

use Yaxun\Core\Util\AdminHelpers;
use Yaxun\Domain\Security\BlocklistService;

/**
 * RtmpIpEditController — add/edit RTMP IP.
 *
 * Route: GET /admin/rtmp_ip → index()
 *
 * @renders Views/admin/rtmp_ip.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class RtmpIpEditController extends BaseAdminController {
    public function index() {
        $this->requirePermission();

        $rIPArr = null;
        $id = $this->input('id');
        if ($id !== null) {
            $rIPArr = BlocklistService::getRTMPIPById($id);
            if (!$rIPArr) {
                AdminHelpers::goHome();
                return;
            }
        }

        $this->setTitle('RTMP IP');
        $this->render('rtmp_ip', compact('rIPArr'));
    }
}
