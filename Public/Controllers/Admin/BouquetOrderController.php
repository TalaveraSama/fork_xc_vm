<?php

namespace Yaxun\Public\Controllers\Admin;

use Yaxun\Domain\Bouquet\BouquetService;

/**
 * BouquetOrderController — Bouquet Order (admin/bouquet_order.php).
 *
 * Drag & drop упорядочивание букетов. POST обработка — legacy post.php.
 *
 * Legacy: admin/bouquet_order.php (167 строк)
 * Route:  GET /admin/bouquet_order → index()
 *
 * @renders Views/admin/bouquet_order.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class BouquetOrderController extends BaseAdminController {
    public function index() {
        $this->requirePermission();
        $this->setTitle('Bouquet Order');

        $bouquets = BouquetService::getAllSimple();

        $this->render('bouquet_order', [
            'bouquets' => $bouquets,
        ]);
    }
}
