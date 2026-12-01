<?php

namespace Yaxun\Public\Controllers\Admin;

/**
 * MysqlSyslogController — System Logs (admin/mysql_syslog.php).
 *
 * Server-side DataTable с системными логами. API block IP.
 *
 * Legacy: admin/mysql_syslog.php (251 строк)
 * Route:  GET /admin/mysql_syslog → index()
 *
 * @renders Views/admin/mysql_syslog.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class MysqlSyslogController extends BaseAdminController {
    public function index() {
        $this->requirePermission();
        $this->setTitle('System Logs');
        $this->render('mysql_syslog');
    }
}
