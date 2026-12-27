<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\Exception;

/**
 * A Mandrill failure, a rejected recipient included; Symfony's exception is getPrevious().
 */
class MailchimpException extends Exception {}
