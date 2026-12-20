<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\Exception;

use JDZ\Mailer\Exception\Exception;

/**
 * A Mandrill failure, a rejected recipient included; Symfony's exception is getPrevious().
 */
class MailchimpException extends Exception {}
