<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\AltBody;

use JDZ\Mailer\AltBody\AltBodyInterface;

/**
 * The built-in text alternative: head, title, style and script removed, tags
 * stripped, entities decoded. No extra dependency.
 */
class BasicAltBody implements AltBodyInterface
{
    /** The plain text of an html body. */
    public function convert(string $html): string
    {
        // a PCRE failure (backtrack limit) keeps the html: the tags are still stripped
        $text = preg_replace('/<(head|title|style|script)[^>]*>.*?<\/\\1>/si', '', $html) ?? $html;

        return \html_entity_decode(
            trim(strip_tags($text), " \n\r\t\v\0\f"),
            \ENT_QUOTES,
            'utf-8',
        );
    }
}
