<?php

namespace Yaxun\Cli;

use Yaxun\Core\Config\SettingsManager;
use Yaxun\Core\Process\ProcessManager;
use Yaxun\Core\Util\Encryption;

/**
 * Общий функционал для cron-задач.
 *
 * Выносит повторяющийся boilerplate: проверка пользователя, cron lock,
 * shutdown handler (закрытие БД + удаление lock-файла).
 *
 * @package Yaxun_CLI
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Vateron Media
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

trait CronTrait {

    /** @var string|null Путь к lock-файлу */
    protected $rIdentifier;

    /**
     * Verify the process is running under the panel service user (xc_vm).
     */
    protected function assertRunAsSystemUser(): bool {
        if ((posix_getpwuid(posix_geteuid())['name'] ?? null) !== 'xc_vm') {
            echo "Please run as the Yaxun service user (xc_vm)!\n";
            return false;
        }
        return true;
    }

    /**
     * @deprecated Use assertRunAsSystemUser()
     */
    protected function assertRunAsXcVm(): bool {
        return $this->assertRunAsSystemUser();
    }

    /**
     * Проверить что процесс запущен от root.
     */
    protected function assertRunAsRoot(): bool {
        if ((posix_getpwuid(posix_geteuid())['name'] ?? null) !== 'root') {
            echo "Please run as root!\n";
            return false;
        }
        return true;
    }

    /**
     * Установить заголовок процесса + time limit.
     */
    protected function setProcessTitle(string $rTitle): void {
        set_time_limit(0);
        cli_set_process_title($rTitle);
    }

    /**
     * Получить cron lock (уникальный файл в CRONS_TMP_PATH).
     * Если lock уже занят — выходит с кодом 0.
     */
    protected function acquireCronLock(): void {
        $this->rIdentifier = CRONS_TMP_PATH . md5(
            Encryption::generateUniqueCode(SettingsManager::getAll()['live_streaming_pass']) . static::class
        );
        ProcessManager::acquireCronLock($this->rIdentifier);
    }

    /**
     * Зарегистрировать shutdown handler: закрытие БД + удаление lock.
     */
    protected function registerShutdown(): void {
        $rIdentifier = &$this->rIdentifier;
        register_shutdown_function(static function () use (&$rIdentifier) {
            global $db;
            if (isset($db) && is_object($db)) {
                $db->close_mysql();
            }
            if (!empty($rIdentifier) && file_exists($rIdentifier)) {
                @unlink($rIdentifier);
            }
        });
    }

    /**
     * Стандартная инициализация cron-задачи.
     *
     * @param string $rTitle Заголовок процесса (например 'XC_VM[Activity]')
     */
    protected function initCron(string $rTitle): void {
        $this->registerShutdown();
        $this->setProcessTitle($rTitle);
        $this->acquireCronLock();
    }
}
