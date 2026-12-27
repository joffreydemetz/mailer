<?php

declare(strict_types=1);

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
    public string $type;
    public string $disposition;

    /**
     * Empty values take the defaults: application/octet-stream, attachment.
     */
    public function __construct(string $path, string $name = '', string $type = '', string $disposition = '')
    {
        if ('' === $type) {
            $type = 'application/octet-stream';
        }

        if ('' === $disposition) {
            $disposition = 'attachment';
        }

        $this->path = $path;
        $this->name = $name;
        $this->type = $type;
        $this->disposition = $disposition;
    }
}
