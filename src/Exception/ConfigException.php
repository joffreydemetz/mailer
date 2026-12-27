<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\Exception;

/**
 * A configuration error (a missing or invalid value, an invalid address, an unreadable DKIM key).
 * It extends \LogicException, not this package's Exception: ExceptionInterface catches both.
 */
class ConfigException extends \LogicException implements ExceptionInterface {}
