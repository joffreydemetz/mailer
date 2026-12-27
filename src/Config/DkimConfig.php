<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\Config;

use JDZ\Mailer\Exception\ConfigException;

/**
 * DKIM Config
 */
class DkimConfig extends Config
{
    /** Set by the first set(). */
    public bool $use = false;

    /** The signing domain; the mailer's domain when empty. */
    public string $domain = '';
    /** The private key: PEM contents or a file:// path. */
    public string $private = '';
    public string $selector = '';
    public string $passphrase = '';

    public function set(string $key, mixed $value): static
    {
        $this->use = true;
        return parent::set($key, $value);
    }

    /** @inheritDoc */
    public function check(): void
    {
        if (false === $this->use) {
            return;
        }

        if ('' === $this->domain) {
            throw new ConfigException('Missing DKIM "domain"');
        }

        if ('' === $this->private) {
            throw new ConfigException('Missing DKIM "private" key');
        }

        if ('' === $this->selector) {
            throw new ConfigException('Missing DKIM "selector" key');
        }

        $this->valid = true;
    }
}
