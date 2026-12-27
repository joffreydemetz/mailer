<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\Config;

use JDZ\Mailer\Config\Config;
use JDZ\Mailer\Exception\ConfigException;

/**
 * Mailchimp Config
 */
class MailchimpConfig extends Config
{
    /** Set by a non-empty apiKey. */
    public bool $use = false;

    public ?string $apiKey = null;
    /** the Mandrill SMTP username (any string); the from address when empty */
    public string $user = '';
    public bool $track_opens = true;
    public bool $track_clicks = true;
    public bool $auto_text = true;
    public bool $auto_html = false;
    public bool $preserve_recipients = true;
    /**
     * @var string[]
     * @deprecated since 2.1.0, removed in 3.0.0: not sent, use Mailer::addTag()
     */
    public array $tags = [];

    /**
     * @return $this
     */
    public function set(string $key, mixed $value)
    {
        if ('apiKey' === $key && $value && is_string($value)) {
            $this->use = true;
            $this->apiKey = $value;
        }

        return parent::set($key, $value);
    }

    /**
     * @param string[]  $tags
     * @return $this
     *
     * @deprecated since 2.1.0, removed in 3.0.0: not sent, use Mailer::addTags()
     */
    public function setTags(array $tags)
    {
        $this->tags = $tags;
        return $this;
    }

    /** @inheritDoc */
    public function check(): void
    {
        if (false === $this->use) {
            return;
        }

        if (!$this->apiKey) {
            throw new ConfigException('Missing Api Key');
        }

        $this->valid = true;
    }
}
