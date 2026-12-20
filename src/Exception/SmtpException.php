<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\Exception;

use JDZ\Mailer\Exception\Exception;

/**
 * An SMTP, sendmail or native transport failure; Symfony's exception is getPrevious().
 */
class SmtpException extends Exception {}
