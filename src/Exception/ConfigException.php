<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\Exception;

/**
 * A configuration error (a missing or invalid value, an invalid address, an unreadable DKIM key).
 * It extends \LogicException, not this package's Exception: catch both.
 */
class ConfigException extends \LogicException {}
