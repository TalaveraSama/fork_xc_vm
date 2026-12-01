<?php

namespace Yaxun\Public\Controllers\Admin;

use Yaxun\Core\Http\RequestManager;
use Yaxun\Domain\Security\BlocklistService;

/**
 * Контроллер редактирования User-Agent (admin/useragent.php)
 *
 * @renders Views/admin/useragent.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class UseragentController extends BaseAdminController {
    public function index() {
        $this->requirePermission();

        $rUAArr = null;
        if (isset(RequestManager::getAll()['id'])) {
            $rUAArr = BlocklistService::getUserAgentById(RequestManager::getAll()['id']);
            if (!$rUAArr) {
                $this->redirect('useragents');
                return;
            }
        }

        $this->setTitle('Block User-Agent');
        $this->render('useragent', compact('rUAArr'));
    }
}
