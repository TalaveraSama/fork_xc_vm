<?php

namespace Yaxun\Public\Controllers\Reseller;

use Yaxun\Domain\Stream\CategoryService;/**
 * ResellerRadiosController — Radio stations listing (read-only).
 *
 * @package Yaxun_Public_Controllers_Reseller
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class ResellerRadiosController extends BaseResellerController
{
    public function index()
    {
        $this->requirePermission();
        $this->setTitle('Radio Stations');
        $this->render('radios', [
            'categories' => CategoryService::getAllByType('radio'),
        ]);
    }
}
