<?php

namespace Yaxun\Public\Controllers\Reseller;

use Yaxun\Core\Auth\Authorization;
use Yaxun\Core\Auth\PageAuthorization;
use Yaxun\Core\Util\AdminHelpers;
use Yaxun\Public\Controllers\Admin\BaseAdminController;

/**
 * BaseResellerController — базовый контроллер для reseller-страниц.
 *
 * Наследует BaseAdminController, переопределяя:
 *   - $scope = 'reseller' (для renderUnifiedLayout и путей views)
 *   - requirePermission() → checkResellerPermissions()
 *
 * @see BaseAdminController
 *
 * @package Yaxun_Public_Controllers_Reseller
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class BaseResellerController extends BaseAdminController
{
    /** @var string Scope: 'reseller' */
    protected $scope = 'reseller';

    /**
     * Проверка прав доступа реселлера.
     * При отказе — redirect на главную + exit.
     */
    protected function requirePermission()
    {
        if (!PageAuthorization::checkResellerPermissions()) {
            AdminHelpers::goHome();
            exit;
        }
    }

    /**
     * Проверка расширенных прав реселлера.
     * Reseller permissions загружены через getGroupPermissions().
     *
     * @param string $type Тип прав
     * @param string $key  Ключ прав
     */
    protected function requireAdvPermission($type, $key)
    {
        if (!Authorization::check($type, $key)) {
            AdminHelpers::goHome();
            exit;
        }
    }
}
