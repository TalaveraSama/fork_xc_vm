<?php

declare(strict_types=1);

namespace Yaxun\Core\Runtime;

/**
 * AutoloadBridge — Transparent namespace compatibility bridge (XcVm\* -> Yaxun\*).
 *
 * Ensures third-party or legacy code referencing `XcVm\*` symbols continues to
 * resolve seamlessly to the canonical `Yaxun\*` classes/interfaces/traits/enums.
 *
 * @package Yaxun_Core_Runtime
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */
final class AutoloadBridge {
    private static bool $registered = false;

    public static function register(): void {
        if (self::$registered) {
            return;
        }
        self::$registered = true;

        spl_autoload_register(static function (string $class): void {
            if (strncmp($class, 'XcVm\\', 5) === 0) {
                $yaxunClass = 'Yaxun\\' . substr($class, 5);
                if (
                    class_exists($yaxunClass)
                    || interface_exists($yaxunClass)
                    || trait_exists($yaxunClass)
                    || (function_exists('enum_exists') && enum_exists($yaxunClass))
                ) {
                    if (
                        !class_exists($class, false)
                        && !interface_exists($class, false)
                        && !trait_exists($class, false)
                        && (!function_exists('enum_exists') || !enum_exists($class, false))
                    ) {
                        @class_alias($yaxunClass, $class);
                    }
                }
            }
        });
    }
}

AutoloadBridge::register();
