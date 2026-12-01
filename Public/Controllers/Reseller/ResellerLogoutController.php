<?php

namespace Yaxun\Public\Controllers\Reseller;

use Yaxun\Core\Auth\SessionManager;/**
 * ResellerLogoutController — Destroys reseller session and redirects to login.
 *
 * @package Yaxun_Public_Controllers_Reseller
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class ResellerLogoutController extends BaseResellerController
{
    public function index()
    {
        SessionManager::clearContext('reseller');
        $this->redirect('./login');
    }
}
