<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\AltBody;

/**
 * Turns the html body into the text alternative.
 */
interface AltBodyInterface
{
    /** The plain text of an html body. */
    public function convert(string $html): string;
}
