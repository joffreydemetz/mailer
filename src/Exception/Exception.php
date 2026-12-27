<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\Exception;

/**
 * A failure at send() (SmtpException, MailchimpException, or anything else, an unreadable attachment included).
 */
class Exception extends \Exception implements ExceptionInterface {}
