<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\Config;

use JDZ\Mailer\Exception\ConfigException;

/**
 * SMTP Config
 */
class SmtpConfig extends Config
{
    /** Set by the first set(). */
    public bool $use = false;

    public int $port = 587;
    /** Whether user and pass are sent. */
    public bool $auth = true;
    /** A host name, an IPv4 address or an [IPv6] address; the mailer's domain when empty. */
    public string $host = '';
    public string $user = '';
    public string $pass = '';
    /** tls (STARTTLS on smtp://) or ssl (smtps://). */
    public string $secure = 'tls';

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

        if ('' === $this->host) {
            throw new ConfigException('Missing SMTP host');
        }

        // the host goes into the DSN as is: / ? # @ : or a space would change it
        if (!preg_match('/^(?:\[[0-9A-Fa-f:.]+\]|[^\/?#@:\[\]\s\x00-\x1F\x7F]+)$/D', $this->host)) {
            throw new ConfigException('Invalid SMTP host: a host name, an IPv4 address or an [IPv6] address, without / ? # @ : or a space');
        }

        if (true === $this->auth) {
            if ('' === $this->user || '' === $this->pass) {
                throw new ConfigException('Username and password required when SMTP auth is set to true');
            }
        }

        $this->valid = true;
    }
}
