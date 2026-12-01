<?php

namespace Yaxun\Cli\CronJobs;

use Yaxun\Cli\CommandInterface;
use Yaxun\Cli\CronTrait;
use Yaxun\Domain\Vod\TmdbCron;
use Yaxun\Infrastructure\Tmdb\TmdbApiService;

/**
 * TmdbCronJob — tmdb cron job
 *
 * @package Yaxun_CLI_CronJobs
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

require_once __DIR__ . '/../CronTrait.php';

class TmdbCronJob implements CommandInterface {
    use CronTrait;

    public function getName(): string {
        return 'cron:tmdb';
    }

    public function getDescription(): string {
        return 'Cron: update TMDB data (series, movies)';
    }

    public function execute(array $rArgs): int {
        if (!$this->assertRunAsSystemUser()) {
            return 1;
        }

        TmdbApiService::requireLibrary();

        $this->initCron('Yaxun[TMDB]');

        $rTimeout = 3600;
        set_time_limit($rTimeout);
        ini_set('max_execution_time', $rTimeout);

        TmdbCron::run();

        return 0;
    }
}
