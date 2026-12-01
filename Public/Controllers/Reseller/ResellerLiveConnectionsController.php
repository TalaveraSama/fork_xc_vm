<?php

namespace Yaxun\Public\Controllers\Reseller;

use Yaxun\Core\Auth\Authorization;
use Yaxun\Core\Config\SettingsManager;
use Yaxun\Core\Http\RequestManager;
use Yaxun\Domain\Stream\StreamRepository;
use Yaxun\Domain\User\UserRepository;/**
 * ResellerLiveConnectionsController — Live connections.
 *
 * @package Yaxun_Public_Controllers_Reseller
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class ResellerLiveConnectionsController extends BaseResellerController
{
    public function index()
    {
        $this->requirePermission();
        $this->setTitle('Live Connections');

        $rRequest = RequestManager::getAll();
        $data = [
            'redisEnabled' => (bool) SettingsManager::getAll()['redis_handler'],
        ];

        if (isset($rRequest['line'])) {
            if (Authorization::check('line', $rRequest['line'])) {
                $data['rSearchLine'] = UserRepository::getLineById($rRequest['line']);
            } else {
                exit();
            }
        }

        if (isset($rRequest['stream'])) {
            $data['rSearchStream'] = StreamRepository::getById($rRequest['stream']);
        }

        $this->render('live_connections', $data);
    }
}
