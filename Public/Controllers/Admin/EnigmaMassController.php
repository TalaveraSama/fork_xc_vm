<?php

namespace Yaxun\Public\Controllers\Admin;

/**
 * Контроллер массового редактирования Enigma-устройств (admin/enigma_mass.php)
 *
 * @renders Views/admin/enigma_mass.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class EnigmaMassController extends BaseAdminController {
    public function index() {
        $this->requirePermission();
        $this->setTitle('Mass Edit Devices');
        $this->render('enigma_mass');
    }
}
