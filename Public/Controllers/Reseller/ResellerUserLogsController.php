<?php

namespace Yaxun\Public\Controllers\Reseller;

/**
 * ResellerUserLogsController — Sub-reseller login logs.
 *
 * @package Yaxun_Public_Controllers_Reseller
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class ResellerUserLogsController extends BaseResellerController
{
    public function index()
    {
        $this->requirePermission();
        $this->setTitle('User Logs');
        $this->render('user_logs');
    }
}
