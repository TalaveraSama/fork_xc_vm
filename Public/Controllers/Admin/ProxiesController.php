<?php

namespace Yaxun\Public\Controllers\Admin;

use Yaxun\Domain\Server\ServerRepository;

/**
 * ProxiesController — Proxy Servers listing.
 *
 * @renders Views/admin/proxies.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class ProxiesController extends BaseAdminController {
    public function index() {
        $this->requirePermission();

        $rServers = ServerRepository::getAll(true);

        $this->setTitle('Proxy Servers');
        $this->render('proxies', compact('rServers'));
    }
}
