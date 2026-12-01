<?php

namespace Yaxun\Cli\Commands;

use Yaxun\Cli\CommandInterface;
use Yaxun\Core\Database\MigrationRunner;

/**
 * DbMigrateCommand — apply pending database migrations
 *
 * @package Yaxun_CLI_Commands
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

class DbMigrateCommand implements CommandInterface {

	public function getName(): string {
		return 'db:migrate';
	}

	public function getDescription(): string {
		return 'Apply pending database migrations from the migrations/ directory';
	}

	public function execute(array $rArgs): int {
		global $db;

		MigrationRunner::run($db);

		return 0;
	}
}
