<?php

namespace Yaxun\Public\Controllers\Player;

use Yaxun\Core\Auth\SessionManager;

/**
 * PlayerLogoutController — player logout controller
 *
 * @package Yaxun_Public_Controllers_Player
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class PlayerLogoutController extends BasePlayerController
{
    public function index()
    {
        SessionManager::clearContext('player');
        header('Location: login');
        exit();
    }
}
