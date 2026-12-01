<?php

namespace Yaxun\Core\Exception\Container;

use Yaxun\Core\Container\Psr\ContainerExceptionInterface;
use Yaxun\Core\Container\ServiceContainer;
use Yaxun\Core\Exception\YaxunException;

/**
 * Base exception for ServiceContainer errors.
 *
 * Implements PSR-11 ContainerExceptionInterface so it is a valid
 * container exception under the PSR spec.
 *
 * @package Yaxun_Core_Exception_Container
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */
class ContainerException extends YaxunException implements ContainerExceptionInterface {}
