<?php

namespace Yaxun\Core\Container\Psr;

/**
 * Thrown when a service identifier is not found in the container.
 *
 * @package Yaxun_Core_Container
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */
class NotFoundException extends \Yaxun\Core\Exception\Container\ContainerException implements NotFoundExceptionInterface {}
