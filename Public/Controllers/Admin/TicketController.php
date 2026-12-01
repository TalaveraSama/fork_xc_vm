<?php

namespace Yaxun\Public\Controllers\Admin;

use Yaxun\Core\Http\RequestManager;
use Yaxun\Domain\User\TicketRepository;

/**
 * Контроллер редактирования тикета (admin/ticket.php)
 *
 * @renders Views/admin/ticket.php
 *
 * @package Yaxun_Public_Controllers_Admin
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class TicketController extends BaseAdminController {
    public function index() {
        $this->requirePermission();

        $rTicket = TicketRepository::getById(RequestManager::getAll()['id']);
        if (!$rTicket) {
            $this->redirect('tickets');
            return;
        }

        $this->setTitle('Ticket');
        $this->render('ticket', compact('rTicket'));
    }
}
