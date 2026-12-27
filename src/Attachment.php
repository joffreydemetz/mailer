<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer;

/**
 * A file to attach (or embed, when its disposition is inline).
 */
class Attachment
{
    public string $path;
    public string $name;
    /** @deprecated since 2.1.0, removed in 3.0.0: not used, symfony/mime picks the encoding */
    public string $encoding;
    public string $type;
    public string $disposition;

    /**
     * Empty values take the defaults: base64, application/octet-stream, attachment.
     *
     * @param string  $encoding  Not used (removed in 3.0.0).
     */
    public function __construct(string $path, string $name = '', string $encoding = '', string $type = '', string $disposition = '')
    {
        if ('' === $encoding) {
            $encoding = 'base64';
        }

        if ('' === $type) {
            $type = 'application/octet-stream';
        }

        if ('' === $disposition) {
            $disposition = 'attachment';
        }

        $this->path = $path;
        $this->name = $name;
        $this->encoding = $encoding;
        $this->type = $type;
        $this->disposition = $disposition;
    }
}
