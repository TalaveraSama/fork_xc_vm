<?php

namespace Yaxun\Public\Controllers\Admin;

use Yaxun\Domain\Security\BlocklistService;

/**
 * RtmpIpController — rtmp ip controller
 *
 * @renders Views/admin/rtmp_ips.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class RtmpIpController extends BaseAdminController {
    public function index() {
        $this->requirePermission();
        global $db;
        $this->setTitle("RTMP IP's");

        $this->render('rtmp_ips', [
            'ips' => BlocklistService::getRTMPIPsSimple(),
        ]);
    }
}
