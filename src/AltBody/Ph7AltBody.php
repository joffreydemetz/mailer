<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\AltBody;

use JDZ\Mailer\AltBody\AltBodyInterface;
use PH7\HtmlToText\Convert;

/**
 * The text alternative by ph-7/html-to-text (require it).
 */
class Ph7AltBody implements AltBodyInterface
{
    /** The plain text of an html body. */
    public function convert(string $html): string
    {
        $html2Text = new Convert($html);
        return $html2Text->getText();
    }
}
