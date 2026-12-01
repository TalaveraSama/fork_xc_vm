<?php

use XcVm\Core\Module\ModuleInterface;
use XcVm\Core\Module\ModuleLoader;

/**
 * Overrides модулей
 *
 * ModuleLoader автоматически обнаруживает все модули из Modules/&lt;name&gt;/module.json.
 * По умолчанию все обнаруженные модули включены.
 *
 * Этот файл содержит только переопределения:
 *   - Отключение модуля:  'module-name' => ['enabled' => false]
 *   - Свой класс модуля:  'module-name' => ['class' => 'CustomModule']
 *
 * Пример:
 *   return [
 *       'example-module' => ['enabled' => false],
 *       'custom-module'   => ['class' => 'MyCustomModule'],
 *   ];
 *
 * Если массив пуст — все обнаруженные модули будут загружены.
 *
 * @see ModuleInterface
 * @see ModuleLoader
 *
 * @package Yaxun_Config
 * @author  Divarion_D <https://github.com/Divarion-D>
 * @copyright 2025-2026 Yaxun
 * @link    https://github.com/TalaveraSama/fork_xc_vm
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */

return [
    // Пример отключения модуля:
    // 'example-module' => ['enabled' => false],
];
