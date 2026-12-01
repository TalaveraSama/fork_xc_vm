<?php

namespace Yaxun\Core\Exception;

/**
 * Base exception for the Yaxun framework.
 *
 * All framework-generated exceptions extend this class so callers can
 * catch Yaxun errors independently of generic PHP exceptions:
 *
 *   try { ... } catch (YaxunException $e) { ... }
 *
 * @package Yaxun_Core_Exception
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */
class YaxunException extends \RuntimeException {}
