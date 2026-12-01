<?php

namespace Yaxun\Infrastructure\Bootstrap;

use Yaxun\Domain\Bouquet\BouquetService;
use Yaxun\Domain\Device\EnigmaService;
use Yaxun\Domain\Device\MagService;
use Yaxun\Domain\Epg\EPG;
use Yaxun\Domain\Epg\EpgService;
use Yaxun\Domain\Line\LineRepository;
use Yaxun\Domain\Line\LineService;
use Yaxun\Domain\Line\PackageService;
use Yaxun\Domain\Security\BlocklistService;
use Yaxun\Domain\Server\ServerRepository;
use Yaxun\Domain\Server\ServerService;
use Yaxun\Domain\Server\SettingsService;
use Yaxun\Domain\Stream\CategoryService;
use Yaxun\Domain\Stream\ChannelService;
use Yaxun\Domain\Stream\ConnectionTracker;
use Yaxun\Domain\Stream\PlaylistGenerator;
use Yaxun\Domain\Stream\ProfileService;
use Yaxun\Domain\Stream\ProviderService;
use Yaxun\Domain\Stream\RadioService;
use Yaxun\Domain\Stream\StreamConfigRepository;
use Yaxun\Domain\Stream\StreamProcess;
use Yaxun\Domain\Stream\StreamRepository;
use Yaxun\Domain\Stream\StreamService;
use Yaxun\Domain\User\GroupService;
use Yaxun\Domain\User\ResellerAPI;
use Yaxun\Domain\User\TicketRepository;
use Yaxun\Domain\User\UserRepository;
use Yaxun\Domain\User\UserService;
use Yaxun\Domain\Vod\EpisodeService;
use Yaxun\Domain\Vod\MovieService;
use Yaxun\Domain\Vod\SeriesService;
use Yaxun\Domain\Vod\TMDbService;

/**
 * DomainDatabaseWiring — inject the request-scoped $db into every domain class.
 *
 * Domain classes use the static setDb() / db() pattern: setDb() stores the
 * injected instance; db() returns it (throwing if it was never set). This is
 * the single source of truth for that wiring, shared by every bootstrap path
 * (XC_Bootstrap and the lightweight WebApiBootstrap) so the list cannot drift.
 *
 * Must run after the DatabaseHandler is created and before any code calls a
 * domain service — in particular LegacyInitializer::initCore(), which invokes
 * ServerRepository::getAll() via exportGlobals().
 *
 * @package Yaxun_Infrastructure_Bootstrap
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */
class DomainDatabaseWiring {
	/**
	 * Wire the injected $db instance into every domain service class.
	 *
	 * @param object $db DatabaseHandler instance.
	 * @return void
	 */
	public static function wire(object $db): void {
		// Every domain service that uses the static setDb()/db() pattern, kept as a
		// single flat list so the wiring cannot drift between bootstrap paths.
		//
		// Each entry is guarded by class_exists() below: the LB build strips whole
		// MAIN-only domains (Domain/User, Domain/Device, Domain/Auth, …), so those
		// classes are simply absent on load-balancer nodes. Wiring must skip a
		// missing class instead of fataling during boot — a load-balancer only
		// needs the streaming/server slice and never touches the MAIN-only ones.
		$services = [
			// Bouquet
			BouquetService::class,
			// Device (MAIN-only — absent on LB)
			EnigmaService::class,
			MagService::class,
			// Epg
			EPG::class,
			EpgService::class,
			// Line
			LineRepository::class,
			LineService::class,
			PackageService::class,
			// Security
			BlocklistService::class,
			// Server
			ServerRepository::class,
			ServerService::class,
			SettingsService::class,
			// Stream
			CategoryService::class,
			ChannelService::class,
			ConnectionTracker::class,
			PlaylistGenerator::class,
			ProfileService::class,
			ProviderService::class,
			RadioService::class,
			StreamConfigRepository::class,
			StreamProcess::class,
			StreamRepository::class,
			StreamService::class,
			// User (MAIN-only — absent on LB)
			GroupService::class,
			ResellerAPI::class,
			TicketRepository::class,
			UserRepository::class,
			UserService::class,
			// Vod
			EpisodeService::class,
			MovieService::class,
			SeriesService::class,
			TMDbService::class,
		];

		foreach ($services as $service) {
			if (class_exists($service)) {
				$service::setDb($db);
			}
		}
	}
}
