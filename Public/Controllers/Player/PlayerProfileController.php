<?php

namespace Yaxun\Public\Controllers\Player;

use Yaxun\Core\Config\SettingsManager;
use Yaxun\Core\Http\RequestManager;
use Yaxun\Core\Util\AdminHelpers;
use Yaxun\Domain\Bouquet\BouquetService;
use Yaxun\Domain\Line\LineService;

/**
 * PlayerProfileController — player profile controller
 *
 * @package Yaxun_Public_Controllers_Player
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class PlayerProfileController extends BasePlayerController
{
    public function index()
    {
        global $db, $rUserInfo;

        if (!SettingsManager::getAll()['player_allow_bouquet']) {
        } else {
            $rBouquetNames = array();

            foreach (BouquetService::getAll() as $rBouquet) {
                if (isset($rBouquet['id'], $rBouquet['bouquet_name'])) {
                    $rBouquetNames[$rBouquet['id']] = $rBouquet['bouquet_name'];
                }
            }

            if (!isset(RequestManager::getAll()['bouquet_order'])) {
            } else {
                $rBouquetOrder = json_decode(RequestManager::getAll()['bouquet_order'], true);
                $rUserInfo['bouquet'] = array_map('intval', AdminHelpers::sortArrayByArray($rUserInfo['bouquet'], $rBouquetOrder));
                $db->query('UPDATE `lines` SET `bouquet` = ? WHERE `id` = ?;', '[' . implode(',', $rUserInfo['bouquet']) . ']', $rUserInfo['id']);

                if (!SettingsManager::getAll()['enable_cache']) {
                } else {
                    LineService::updateLineSignal($rUserInfo['id']);
                }
            }
        }

        $GLOBALS['_TITLE'] = 'Profile';

        $this->render('profile', [
            'rBouquetNames' => (isset($rBouquetNames) ? $rBouquetNames : []),
        ]);
    }
}
