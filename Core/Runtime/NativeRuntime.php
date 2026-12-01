<?php

declare(strict_types=1);

namespace Yaxun\Core\Runtime;

/**
 * NativeRuntime — Yaxun adapter for the precompiled C runtime extension (`xcvm_core.so`).
 *
 * Isolates all interactions with the binary extension symbol `\XC_VM` behind a single
 * clean Yaxun API while maintaining 100% ABI compatibility with `xcvm_core.so`.
 *
 * @package Yaxun_Core_Runtime
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */
final class NativeRuntime {

    public static function isAvailable(): bool {
        return class_exists('XC_VM', false);
    }

    public static function hasMethod(string $method): bool {
        return class_exists('XC_VM', false) && method_exists('XC_VM', $method);
    }

    public static function dbConnect(bool $migrate = false) {
        return \XC_VM::db_connect($migrate);
    }

    public static function dbDump(string $filename, array $ignoreTables = []): void {
        \XC_VM::db_dump($filename, $ignoreTables);
    }

    public static function dbRestore(string $filename, ?string $database = null): bool {
        if ($database !== null) {
            return (bool) \XC_VM::db_restore($filename, $database);
        }
        return (bool) \XC_VM::db_restore($filename);
    }

    public static function dbGrant(string $host): void {
        \XC_VM::db_grant($host);
    }

    public static function dbRevoke(string $host): void {
        \XC_VM::db_revoke($host);
    }

    public static function redisConnect(): ?\Redis {
        $redis = \XC_VM::redis_connect();
        return is_object($redis) ? $redis : null;
    }

    public static function configServer(): array {
        $result = \XC_VM::config_server();
        return is_array($result) ? $result : [];
    }

    public static function configSetRedis(string $host, int $port, string $password): bool {
        if (!self::hasMethod('config_set_redis')) {
            return false;
        }
        return (bool) \XC_VM::config_set_redis($host, $port, $password);
    }

    public static function configPack(string $installId, array $overrides = []): string {
        return (string) \XC_VM::config_pack($installId, $overrides);
    }

    public static function installId(): string {
        return (string) \XC_VM::install_id();
    }

    public static function panelRegister(string $apiKey = '') {
        return \XC_VM::panel_register($apiKey);
    }

    public static function moduleInstall(string $slug, string $version, string $apiKey = '') {
        return \XC_VM::module_install($slug, $version, $apiKey);
    }

    public static function moduleLicense(string $slug, string $encodedServerData, string $apiKey = '') {
        return \XC_VM::module_license($slug, $encodedServerData, $apiKey);
    }

    public static function moduleLatest(string $slug) {
        if (!self::hasMethod('module_latest')) {
            return null;
        }
        return \XC_VM::module_latest($slug);
    }

    public static function __callStatic(string $name, array $arguments) {
        return \XC_VM::$name(...$arguments);
    }
}
