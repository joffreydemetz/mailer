<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\Exception;

/**
 * An SMTP, sendmail or native transport failure; Symfony's exception is getPrevious().
 */
class SmtpException extends Exception {}
