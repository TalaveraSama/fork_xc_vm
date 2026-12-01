<?php

namespace Yaxun\Public\Controllers\Admin;

/**
 * EditProfileController — Edit Profile.
 * Note: no checkPermissions — profile is accessible to any logged-in admin.
 *
 * @renders Views/admin/edit_profile.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class EditProfileController extends BaseAdminController {
    public function index() {
        $this->setTitle('Edit Profile');
        $this->render('edit_profile');
    }
}
