<?php

use Yaxun\Core\Http\Router;
use Yaxun\Domain\Epg\EPG;
use Yaxun\Public\Controllers\Admin\AdminLogoutController;
use Yaxun\Public\Controllers\Admin\AdminResizeController;
use Yaxun\Public\Controllers\Admin\AjaxController;
use Yaxun\Public\Controllers\Admin\ArchiveController;
use Yaxun\Public\Controllers\Admin\AsnsController;
use Yaxun\Public\Controllers\Admin\BackupsController;
use Yaxun\Public\Controllers\Admin\BrandingController;
use Yaxun\Public\Controllers\Admin\BouquetController;
use Yaxun\Public\Controllers\Admin\BouquetListController;
use Yaxun\Public\Controllers\Admin\BouquetOrderController;
use Yaxun\Public\Controllers\Admin\BouquetSortController;
use Yaxun\Public\Controllers\Admin\CacheController;
use Yaxun\Public\Controllers\Admin\ChannelOrderController;
use Yaxun\Public\Controllers\Admin\ClientLogController;
use Yaxun\Public\Controllers\Admin\CodeController;
use Yaxun\Public\Controllers\Admin\CodeEditController;
use Yaxun\Public\Controllers\Admin\CreatedChannelController;
use Yaxun\Public\Controllers\Admin\CreatedChannelListController;
use Yaxun\Public\Controllers\Admin\CreatedChannelMassController;
use Yaxun\Public\Controllers\Admin\CreditLogsController;
use Yaxun\Public\Controllers\Admin\DashboardController;
use Yaxun\Public\Controllers\Admin\EditProfileController;
use Yaxun\Public\Controllers\Admin\EnigmaController;
use Yaxun\Public\Controllers\Admin\EnigmaMassController;
use Yaxun\Public\Controllers\Admin\EnigmasController;
use Yaxun\Public\Controllers\Admin\EpgController;
use Yaxun\Public\Controllers\Admin\EpgListController;
use Yaxun\Public\Controllers\Admin\EpgViewController;
use Yaxun\Public\Controllers\Admin\EpisodeController;
use Yaxun\Public\Controllers\Admin\EpisodeListController;
use Yaxun\Public\Controllers\Admin\EpisodeMassController;
use Yaxun\Public\Controllers\Admin\FingerprintController;
use Yaxun\Public\Controllers\Admin\GroupController;
use Yaxun\Public\Controllers\Admin\GroupEditController;
use Yaxun\Public\Controllers\Admin\HmacController;
use Yaxun\Public\Controllers\Admin\HmacEditController;
use Yaxun\Public\Controllers\Admin\IpController;
use Yaxun\Public\Controllers\Admin\IpEditController;
use Yaxun\Public\Controllers\Admin\IspController;
use Yaxun\Public\Controllers\Admin\IspEditController;
use Yaxun\Public\Controllers\Admin\LineActivityController;
use Yaxun\Public\Controllers\Admin\LineController;
use Yaxun\Public\Controllers\Admin\LineIpsController;
use Yaxun\Public\Controllers\Admin\LineListController;
use Yaxun\Public\Controllers\Admin\LineMassController;
use Yaxun\Public\Controllers\Admin\LiveConnectionsController;
use Yaxun\Public\Controllers\Admin\LoginController;
use Yaxun\Public\Controllers\Admin\LoginLogController;
use Yaxun\Public\Controllers\Admin\MagController;
use Yaxun\Public\Controllers\Admin\MagEventController;
use Yaxun\Public\Controllers\Admin\MagMassController;
use Yaxun\Public\Controllers\Admin\MagscanSettingsController;
use Yaxun\Public\Controllers\Admin\MagsController;
use Yaxun\Public\Controllers\Admin\MassDeleteController;
use Yaxun\Public\Controllers\Admin\ModulesController;
use Yaxun\Public\Controllers\Admin\MovieController;
use Yaxun\Public\Controllers\Admin\MovieListController;
use Yaxun\Public\Controllers\Admin\MovieMassController;
use Yaxun\Public\Controllers\Admin\MysqlSyslogController;
use Yaxun\Public\Controllers\Admin\OndemandController;
use Yaxun\Public\Controllers\Admin\PackageController;
use Yaxun\Public\Controllers\Admin\PackageEditController;
use Yaxun\Public\Controllers\Admin\PanelLogController;
use Yaxun\Public\Controllers\Admin\PlayerEmbedController;
use Yaxun\Public\Controllers\Admin\PostController;
use Yaxun\Public\Controllers\Admin\ProcessMonitorController;
use Yaxun\Public\Controllers\Admin\ProfileController;
use Yaxun\Public\Controllers\Admin\ProfileEditController;
use Yaxun\Public\Controllers\Admin\ProviderController;
use Yaxun\Public\Controllers\Admin\ProviderEditController;
use Yaxun\Public\Controllers\Admin\ProxiesController;
use Yaxun\Public\Controllers\Admin\ProxyController;
use Yaxun\Public\Controllers\Admin\QueueController;
use Yaxun\Public\Controllers\Admin\QuickToolsController;
use Yaxun\Public\Controllers\Admin\RadioController;
use Yaxun\Public\Controllers\Admin\RadioListController;
use Yaxun\Public\Controllers\Admin\RadioMassController;
use Yaxun\Public\Controllers\Admin\RecordController;
use Yaxun\Public\Controllers\Admin\RestreamLogController;
use Yaxun\Public\Controllers\Admin\ReviewController;
use Yaxun\Public\Controllers\Admin\RtmpIpController;
use Yaxun\Public\Controllers\Admin\RtmpIpEditController;
use Yaxun\Public\Controllers\Admin\RtmpMonitorController;
use Yaxun\Public\Controllers\Admin\SerieController;
use Yaxun\Public\Controllers\Admin\SeriesListController;
use Yaxun\Public\Controllers\Admin\SeriesMassController;
use Yaxun\Public\Controllers\Admin\ServerController;
use Yaxun\Public\Controllers\Admin\ServerInstallController;
use Yaxun\Public\Controllers\Admin\ServerListController;
use Yaxun\Public\Controllers\Admin\ServerOrderController;
use Yaxun\Public\Controllers\Admin\ServerViewController;
use Yaxun\Public\Controllers\Admin\SessionController;
use Yaxun\Public\Controllers\Admin\SettingsController;
use Yaxun\Public\Controllers\Admin\SetupController;
use Yaxun\Public\Controllers\Admin\StreamCategoriesController;
use Yaxun\Public\Controllers\Admin\StreamCategoryController;
use Yaxun\Public\Controllers\Admin\StreamController;
use Yaxun\Public\Controllers\Admin\StreamErrorsController;
use Yaxun\Public\Controllers\Admin\StreamListController;
use Yaxun\Public\Controllers\Admin\StreamMassController;
use Yaxun\Public\Controllers\Admin\StreamRankController;
use Yaxun\Public\Controllers\Admin\StreamReviewController;
use Yaxun\Public\Controllers\Admin\StreamToolsController;
use Yaxun\Public\Controllers\Admin\StreamViewController;
use Yaxun\Public\Controllers\Admin\TableController;
use Yaxun\Public\Controllers\Admin\TheftDetectionController;
use Yaxun\Public\Controllers\Admin\TicketController;
use Yaxun\Public\Controllers\Admin\TicketsController;
use Yaxun\Public\Controllers\Admin\TicketViewController;
use Yaxun\Public\Controllers\Admin\TmdbController;
use Yaxun\Public\Controllers\Admin\UseragentController;
use Yaxun\Public\Controllers\Admin\UseragentsController;
use Yaxun\Public\Controllers\Admin\UserController;
use Yaxun\Public\Controllers\Admin\UserLogsController;
use Yaxun\Public\Controllers\Admin\UserMassController;
use Yaxun\Public\Controllers\Admin\UsersController;

/**
 * Admin Routes Definition
 *
 * Defines all HTTP routes for the administrative panel.
 * Maps URL endpoints to their corresponding controller actions.
 *
 * Loaded by the Front Controller when scope = 'admin'.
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

// ─── List Pages ────────────────────────────────────

$router->get('ips', [IpController::class, 'index']);
$router->get('isps', [IspController::class, 'index']);
$router->get('hmacs', [HmacController::class, 'index']);
$router->get('groups', [GroupController::class, 'index']);
$router->get('codes', [CodeController::class, 'index']);
$router->get('packages', [PackageController::class, 'index']);
$router->get('rtmp_ips', [RtmpIpController::class, 'index']);
$router->get('profiles', [ProfileController::class, 'index']);
$router->get('providers', [ProviderController::class, 'index']);
$router->get('theft_detection', [TheftDetectionController::class, 'index']);

// ─── Group E: Bouquets ─────────────────────────────

$router->get('bouquets', [BouquetListController::class, 'index']);
$router->get('bouquet', [BouquetController::class, 'index']);
$router->get('bouquet_order', [BouquetOrderController::class, 'index']);
$router->get('bouquet_sort', [BouquetSortController::class, 'index']);

// ─── Group G: Simple Listings ──────────────────────

$router->get('login_logs', [LoginLogController::class, 'index']);
$router->get('mysql_syslog', [MysqlSyslogController::class, 'index']);
$router->get('mag_events', [MagEventController::class, 'index']);
$router->get('restream_logs', [RestreamLogController::class, 'index']);
$router->get('panel_logs', [PanelLogController::class, 'index']);
$router->get('epgs', [EpgListController::class, 'index']);

// ─── Group D: Servers ──────────────────────────────

$router->get('servers', [ServerListController::class, 'index']);
$router->get('server', [ServerController::class, 'index']);
$router->get('server_view', [ServerViewController::class, 'index']);
$router->get('server_install', [ServerInstallController::class, 'index']);

// ─── Group F: Settings ─────────────────────────────

$router->get('settings', [SettingsController::class, 'index']);
$router->any('branding', [BrandingController::class, 'index']);
$router->any('modules', [ModulesController::class, 'index']);
$router->get('magscan_settings', [MagscanSettingsController::class, 'index']);

// ─── Group C: Lines ────────────────────────────────

$router->get('lines', [LineListController::class, 'index']);
$router->get('line', [LineController::class, 'index']);
$router->get('line_mass', [LineMassController::class, 'index']);
$router->get('line_activity', [LineActivityController::class, 'index']);
$router->get('line_ips', [LineIpsController::class, 'index']);
$router->get('client_logs', [ClientLogController::class, 'index']);

// ─── Group B: VOD ──────────────────────────────────

$router->get('movies', [MovieListController::class, 'index']);
$router->get('movie', [MovieController::class, 'index']);
$router->get('movie_mass', [MovieMassController::class, 'index']);
$router->get('series', [SeriesListController::class, 'index']);
$router->get('serie', [SerieController::class, 'index']);
$router->get('series_mass', [SeriesMassController::class, 'index']);
$router->get('episodes', [EpisodeListController::class, 'index']);
$router->get('episode', [EpisodeController::class, 'index']);
$router->get('episodes_mass', [EpisodeMassController::class, 'index']);
$router->get('ondemand', [OndemandController::class, 'index']);

// ─── Group A: Streams ──────────────────────────────

$router->get('streams', [StreamListController::class, 'index']);
$router->get('stream', [StreamController::class, 'index']);
$router->get('stream_mass', [StreamMassController::class, 'index']);
$router->get('stream_categories', [StreamCategoriesController::class, 'index']);
$router->get('stream_category', [StreamCategoryController::class, 'index']);
$router->get('stream_errors', [StreamErrorsController::class, 'index']);
$router->get('stream_rank', [StreamRankController::class, 'index']);
$router->any('stream_review', [StreamReviewController::class, 'index']);
$router->get('stream_tools', [StreamToolsController::class, 'index']);
$router->get('stream_view', [StreamViewController::class, 'index']);
$router->get('channel_order', [ChannelOrderController::class, 'index']);
$router->get('created_channel', [CreatedChannelController::class, 'index']);
$router->get('created_channels', [CreatedChannelListController::class, 'index']);
$router->get('created_channel_mass', [CreatedChannelMassController::class, 'index']);
$router->get('live_connections', [LiveConnectionsController::class, 'index']);
$router->get('rtmp_monitor', [RtmpMonitorController::class, 'index']);
$router->get('radio', [RadioController::class, 'index']);
$router->get('radios', [RadioListController::class, 'index']);
$router->get('radio_mass', [RadioMassController::class, 'index']);
$router->get('record', [RecordController::class, 'index']);

// ─── Group H: Pilot Detail Pages ──────────────────

$router->get('ip', [IpEditController::class, 'index']);
$router->get('isp', [IspEditController::class, 'index']);
$router->get('hmac', [HmacEditController::class, 'index']);
$router->get('group', [GroupEditController::class, 'index']);
$router->get('code', [CodeEditController::class, 'index']);
$router->get('package', [PackageEditController::class, 'index']);
$router->get('rtmp_ip', [RtmpIpEditController::class, 'index']);
$router->get('profile', [ProfileEditController::class, 'index']);
$router->get('provider', [ProviderEditController::class, 'index']);

// ─── Group I: Users / Agents ──────────────────────

$router->get('users', [UsersController::class, 'index']);
$router->any('user', [UserController::class, 'index']);
$router->any('user_mass', [UserMassController::class, 'index']);
$router->get('user_logs', [UserLogsController::class, 'index']);
$router->get('useragents', [UseragentsController::class, 'index']);
$router->any('useragent', [UseragentController::class, 'index']);

// ─── Group J: Devices MAG / Enigma ────────────────

$router->get('mags', [MagsController::class, 'index']);
$router->any('mag', [MagController::class, 'index']);
$router->any('mag_mass', [MagMassController::class, 'index']);
$router->get('enigmas', [EnigmasController::class, 'index']);
$router->any('enigma', [EnigmaController::class, 'index']);
$router->any('enigma_mass', [EnigmaMassController::class, 'index']);

// ─── Group K: Tickets / EPG ───────────────────────

$router->get('tickets', [TicketsController::class, 'index']);
$router->any('ticket', [TicketController::class, 'index']);
$router->get('ticket_view', [TicketViewController::class, 'index']);
$router->any('epg', [EpgController::class, 'index']);
$router->get('epg_view', [EpgViewController::class, 'index']);

// ─── Group M: System ──────────────────────────────

$router->get('dashboard', [DashboardController::class, 'index']);
$router->get('backups', [BackupsController::class, 'index']);
$router->any('cache', [CacheController::class, 'index']);
$router->any('process_monitor', [ProcessMonitorController::class, 'index']);
$router->get('queue', [QueueController::class, 'index']);
$router->any('quick_tools', [QuickToolsController::class, 'index']);
$router->any('mass_delete', [MassDeleteController::class, 'index']);
$router->any('server_order', [ServerOrderController::class, 'index']);

// ─── Group N: Misc ────────────────────────────────

$router->get('credit_logs', [CreditLogsController::class, 'index']);
$router->get('edit_profile', [EditProfileController::class, 'index']);
$router->get('fingerprint', [FingerprintController::class, 'index']);
$router->get('proxies', [ProxiesController::class, 'index']);
$router->any('proxy', [ProxyController::class, 'index']);
$router->any('review', [ReviewController::class, 'index']);
$router->any('archive', [ArchiveController::class, 'index']);
$router->get('asns', [AsnsController::class, 'index']);
$router->get('resize', [AdminResizeController::class, 'index']);

// ─── Formerly unrouted pages ─────────────────────────

$router->get('logout', [AdminLogoutController::class, 'index']);
$router->any('player', [PlayerEmbedController::class, 'index']);
$router->any('post', [PostController::class, 'index']);
$router->any('table', [TableController::class, 'index']);
$router->any('api', [AjaxController::class, 'index']);

// ─── Admin-ajax API actions (consumed via $router->dispatchApi() fallback) ───

$router->api('tmdb_search', [TmdbController::class, 'search']);
$router->api('tmdb',        [TmdbController::class, 'details']);

// ─── No-bootstrap pages (login, setup, database, session) ────

$router->get('session', [SessionController::class, 'index']);
$router->any('login', [LoginController::class, 'index']);
$router->any('setup', [SetupController::class, 'index']);
$router->any('database', [SetupController::class, 'database']);
$router->get('index', [LoginController::class, 'index']);