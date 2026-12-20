<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\Exception;

/**
 * A failure at send() (SmtpException, MailchimpException, or anything else, an unreadable attachment included).
 */
class Exception extends \Exception {}
