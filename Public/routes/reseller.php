<?php

use Yaxun\Core\Http\Router;
use Yaxun\Public\Controllers\Reseller\ResellerApiController;
use Yaxun\Public\Controllers\Reseller\ResellerCreatedChannelsController;
use Yaxun\Public\Controllers\Reseller\ResellerDashboardController;
use Yaxun\Public\Controllers\Reseller\ResellerEditProfileController;
use Yaxun\Public\Controllers\Reseller\ResellerEnigmaController;
use Yaxun\Public\Controllers\Reseller\ResellerEnigmasController;
use Yaxun\Public\Controllers\Reseller\ResellerEpgViewController;
use Yaxun\Public\Controllers\Reseller\ResellerEpisodesController;
use Yaxun\Public\Controllers\Reseller\ResellerLineActivityController;
use Yaxun\Public\Controllers\Reseller\ResellerLineController;
use Yaxun\Public\Controllers\Reseller\ResellerLinesController;
use Yaxun\Public\Controllers\Reseller\ResellerLiveConnectionsController;
use Yaxun\Public\Controllers\Reseller\ResellerLoginController;
use Yaxun\Public\Controllers\Reseller\ResellerLogoutController;
use Yaxun\Public\Controllers\Reseller\ResellerMagController;
use Yaxun\Public\Controllers\Reseller\ResellerMagsController;
use Yaxun\Public\Controllers\Reseller\ResellerMoviesController;
use Yaxun\Public\Controllers\Reseller\ResellerPostController;
use Yaxun\Public\Controllers\Reseller\ResellerRadiosController;
use Yaxun\Public\Controllers\Reseller\ResellerResizeController;
use Yaxun\Public\Controllers\Reseller\ResellerSessionController;
use Yaxun\Public\Controllers\Reseller\ResellerStreamsController;
use Yaxun\Public\Controllers\Reseller\ResellerTableController;
use Yaxun\Public\Controllers\Reseller\ResellerTicketController;
use Yaxun\Public\Controllers\Reseller\ResellerTicketsController;
use Yaxun\Public\Controllers\Reseller\ResellerTicketViewController;
use Yaxun\Public\Controllers\Reseller\ResellerUserController;
use Yaxun\Public\Controllers\Reseller\ResellerUserLogsController;
use Yaxun\Public\Controllers\Reseller\ResellerUsersController;

/**
 * Reseller Routes
 *
 * Маршруты панели реселлера.
 * Файл подключается Front Controller'ом (index.php) при scope = 'reseller'.
 * Переменная $router (Router::getInstance()) доступна из вызывающего контекста.
 *
 * @see public/index.php
 * @see core/Http/Router.php
 *
 * @package Yaxun_Public_Routes
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

// ─── Dashboard & Profile ───────────────────────────

$router->get('dashboard', [ResellerDashboardController::class, 'index']);
$router->get('edit_profile', [ResellerEditProfileController::class, 'index']);
$router->get('logout', [ResellerLogoutController::class, 'index']);
$router->get('session', [ResellerSessionController::class, 'index']);

// ─── Auth & Infrastructure ─────────────────────────────────────

$router->get('login', [ResellerLoginController::class, 'index']);
$router->post('login', [ResellerLoginController::class, 'index']);
$router->get('index', [ResellerLoginController::class, 'index']);
$router->post('post', [ResellerPostController::class, 'index']);
$router->get('api', [ResellerApiController::class, 'index']);
$router->post('api', [ResellerApiController::class, 'index']);
$router->get('table', [ResellerTableController::class, 'index']);
$router->post('table', [ResellerTableController::class, 'index']);
$router->get('resize', [ResellerResizeController::class, 'index']);

// ─── Lines ─────────────────────────────────────────

$router->get('lines', [ResellerLinesController::class, 'index']);
$router->get('line', [ResellerLineController::class, 'index']);
$router->get('line_activity', [ResellerLineActivityController::class, 'index']);
$router->get('live_connections', [ResellerLiveConnectionsController::class, 'index']);

// ─── Devices MAG / Enigma ──────────────────────────

$router->get('mags', [ResellerMagsController::class, 'index']);
$router->get('mag', [ResellerMagController::class, 'index']);
$router->get('enigmas', [ResellerEnigmasController::class, 'index']);
$router->get('enigma', [ResellerEnigmaController::class, 'index']);

// ─── Content ───────────────────────────────────────

$router->get('streams', [ResellerStreamsController::class, 'index']);
$router->get('movies', [ResellerMoviesController::class, 'index']);
$router->get('radios', [ResellerRadiosController::class, 'index']);
$router->get('episodes', [ResellerEpisodesController::class, 'index']);
$router->get('created_channels', [ResellerCreatedChannelsController::class, 'index']);
$router->get('epg_view', [ResellerEpgViewController::class, 'index']);

// ─── Tickets ───────────────────────────────────────

$router->get('tickets', [ResellerTicketsController::class, 'index']);
$router->get('ticket', [ResellerTicketController::class, 'index']);
$router->get('ticket_view', [ResellerTicketViewController::class, 'index']);

// ─── Users ─────────────────────────────────────────

$router->get('users', [ResellerUsersController::class, 'index']);
$router->get('user', [ResellerUserController::class, 'index']);
$router->get('user_logs', [ResellerUserLogsController::class, 'index']);
