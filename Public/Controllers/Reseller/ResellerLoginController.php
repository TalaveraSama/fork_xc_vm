<?php

namespace Yaxun\Public\Controllers\Reseller;

use Yaxun\Core\Config\SettingsManager;
use Yaxun\Core\Http\RequestManager;
use Yaxun\Core\Util\NetworkUtils;
use Yaxun\Domain\Security\BlocklistService;
use Yaxun\Domain\User\ResellerAPI;/**
 * ResellerLoginController — Login page for reseller panel.
 *
 * Migrated from reseller/login.php.
 * This controller handles its own bootstrap since the login page
 * must work without an active session.
 *
 * @package Yaxun_Public_Controllers_Reseller
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class ResellerLoginController
{
    public function index()
    {
        // Bootstrap (login page is in noBootstrapPages, so FC skips bootstrap)
        require_once MAIN_HOME . 'bootstrap.php';
        \Yaxun_Bootstrap::boot(\Yaxun_Bootstrap::CONTEXT_ADMIN);
        \Yaxun\Core\Security\RequestSecurity::startSecureSession();

        // Already logged in → dashboard
        if (isset($_SESSION['reseller'])) {
            header('Location: dashboard');
            exit();
        }

        $rIP = NetworkUtils::getUserIP();

        // Flood protection
        $rSettings = SettingsManager::getAll();
        global $db, $language, $rHues;

        if (intval($rSettings['login_flood']) > 0) {
            $db->query(
                "SELECT COUNT(`id`) AS `count` FROM `login_logs` WHERE `status` = 'INVALID_LOGIN' AND `login_ip` = ? AND `date` >= (UNIX_TIMESTAMP() - 86400);",
                $rIP
            );

            if ($db->num_rows() === 1 && intval($db->get_row()['count']) >= intval($rSettings['login_flood'])) {
                BlocklistService::blockIP(['ip' => $rIP, 'notes' => 'LOGIN FLOOD ATTACK']);
                exit();
            }
        }

        // Process login POST
        $_STATUS = null;
        if (isset(RequestManager::getAll()['login'])) {
            $rReturn = ResellerAPI::processLogin(RequestManager::getAll());
            $_STATUS = $rReturn['status'];

            if ($_STATUS === STATUS_SUCCESS) {
                \Yaxun\Core\Security\RequestSecurity::regenerateSession();
                $rReferer = (string) (RequestManager::getAll()['referrer'] ?? '');
                if ($rReferer !== '') {
                    $rReferer = \Yaxun\Core\Security\RequestSecurity::sanitizePageSlug($rReferer, 'dashboard');
                    if (substr($rReferer, 0, 6) === 'logout') {
                        $rReferer = 'dashboard';
                    }
                    header('Location: ' . $rReferer);
                } else {
                    header('Location: dashboard');
                }
                exit();
            }
        }

        // Render login view
        $__viewFile = MAIN_HOME . 'Public/Views/reseller/login.php';
        $referrer = htmlspecialchars(RequestManager::getAll()['referrer'] ?? '');

        if (file_exists($__viewFile)) {
            require $__viewFile;
        } else {
            http_response_code(500);
            echo 'Login view not found';
        }
    }
}
