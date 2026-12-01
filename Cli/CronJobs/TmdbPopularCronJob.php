<?php

namespace Yaxun\Cli\CronJobs;

use Yaxun\Cli\CommandInterface;
use Yaxun\Cli\CronTrait;
use Yaxun\Domain\Vod\TmdbPopularCron;
use Yaxun\Infrastructure\Tmdb\TmdbApiService;

/**
 * TmdbPopularCronJob — tmdb popular cron job
 *
 * @package Yaxun_CLI_CronJobs
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

require_once __DIR__ . '/../CronTrait.php';

class TmdbPopularCronJob implements CommandInterface {
    use CronTrait;

    public function getName(): string {
        return 'cron:tmdb_popular';
    }

    public function getDescription(): string {
        return 'Cron: update popular TMDB movies';
    }

    public function execute(array $rArgs): int {
        if (!$this->assertRunAsSystemUser()) {
            return 1;
        }

        $this->initCron('Yaxun[Popular]');

        TmdbApiService::requireLibrary();

        TmdbPopularCron::run();

        return 0;
    }
}
