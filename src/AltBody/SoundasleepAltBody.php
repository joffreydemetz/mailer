<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\AltBody;

use JDZ\Mailer\AltBody\AltBodyInterface;
use Soundasleep\Html2Text;

/**
 * The text alternative by soundasleep/html2text 2.x (require it): links dropped.
 */
class SoundasleepAltBody implements AltBodyInterface
{
    /** The plain text of an html body. */
    public function convert(string $html): string
    {
        return Html2Text::convert($html, [
            'ignore_errors' => false,
            'drop_links' => true,
            'char_set' => 'auto',
        ]);
    }
}
