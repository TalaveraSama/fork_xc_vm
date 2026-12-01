<?php

namespace Yaxun\Public\Controllers\Admin;

use Yaxun\Domain\Bouquet\BouquetService;

/**
 * SettingsPlexController — Plex Settings (admin/settings_plex.php).
 *
 * GET /settings_plex
 * Multi-tab form with plex scanner settings + movie/TV category mapping.
 * View content comes from modules/plex/views/.
 *
 * @renders Views/admin/settings_plex.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class SettingsPlexController extends BaseAdminController {
    public function index(): void {
        $this->requirePermission();

        $rBouquets = BouquetService::getAllSimple();
        if (!is_array($rBouquets)) {
            $rBouquets = [];
        }

        $this->setTitle('Plex Settings');
        $this->render('settings_plex', compact('rBouquets'));
    }
}
