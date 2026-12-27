<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer;

use JDZ\Mailer\Config\ContentConfig;
use JDZ\Mailer\Config\SmtpConfig;
use JDZ\Mailer\Config\DkimConfig;
use JDZ\Mailer\Config\MailchimpConfig;
use JDZ\Mailer\Message\EmailBuilder;
use JDZ\Mailer\Transport\DsnBuilder;
use JDZ\Mailer\Address;
use JDZ\Mailer\Attachment;
use JDZ\Mailer\AltBody\BasicAltBody;
use JDZ\Mailer\Exception\Exception;
use JDZ\Mailer\Exception\ConfigException;
use JDZ\Mailer\Exception\MailchimpException;
use JDZ\Mailer\Exception\SmtpException;
use Symfony\Component\Mailer\Bridge\Mailchimp\Transport\MandrillTransportFactory;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Crypto\DkimSigner;

/**
 * Mail — a facade over symfony/mailer: the config keys become a transport DSN
 * (DsnBuilder), the addresses and content a Symfony Email (EmailBuilder).
 *
 * Configure it with set() / setProperties() or the setters, then send().
 */
class Mailer
{
    /**
     * The transport: mail (PHP's mail()), smtp, mailchimp, sendmail or qmail.
     * setSMTP() and setDKIM() set smtp, setMailchimp() sets mailchimp: the last call wins.
     */
    public string $type = 'mail';
    /** a symfony/mailer DSN set here bypasses the type / smtp / mailchimp configs */
    public string $dsn = '';
    /** The sender's domain (domain.tld): required, except for Mailchimp; the SMTP host and DKIM domain default to it. */
    public string $domain = '';
    /** The Date header, any date DateTimeImmutable reads; generated when empty. */
    public string $timestamp = '';
    /** @deprecated since 2.1.0, removed in 3.0.0: not used */
    public string $language = 'fr';
    /** The charset of the bodies. */
    public string $charset = 'utf-8';

    /** Skips the TLS peer verification (verify_peer=0): a local SMTP with a self-signed certificate only, never in production. */
    public bool $localMode = false;
    /** A config that fails its check falls back to the next transport (mailchimp > smtp > mail), and the valid ones are chained in a failover(). */
    public bool $useFallback = false;
    /** Highest priority (X-Priority: 1, X-MC-Important on Mailchimp). */
    public bool $important = false;

    public SMTPConfig $smtp;
    public DkimConfig $dkim;
    public MailchimpConfig $mailchimp;
    public ContentConfig $content;

    public ?Address $from = null;
    /** @var Address[] */
    public array $recipients = [];
    /** @var Address[] */
    public array $replyTos = [];
    /** @var Address[] */
    public array $ccs = [];
    /** @var Address[] */
    public array $bccs = [];
    /** @var Attachment[] */
    public array $attachments = [];
    /** @var string[] the Mailchimp tags (X-MC-Tags) */
    public array $tags = [];
    public string $subject = '';

    /** @var string[] the SMTP conversation Symfony reports, line by line, after send() */
    public array $DebugInfos = [];

    private bool $noReply = false;

    /** Empty configs and the BasicAltBody formatter. */
    public function __construct()
    {
        $this->smtp = new SMTPConfig();
        $this->dkim = new DkimConfig();
        $this->mailchimp = new MailchimpConfig();
        $this->content = new ContentConfig();

        $this->content->altBodyFormatter = new BasicAltBody();
    }

    /**
     * set() each key.
     *
     * @param array<string, mixed>  $properties
     * @return $this
     *
     * @throws ConfigException  An unknown key or a value of the wrong shape.
     */
    public function setProperties(array $properties = [])
    {
        foreach ($properties as $key => $value) {
            $this->set($key, $value);
        }
        return $this;
    }

    /**
     * Set one key: a config (content, smtp, dkim, mailchimp: an array of its keys),
     * an address (from, noReply, recipient, replyTo, cc, bcc: ['email' => ..., 'name' => ...]),
     * a list (recipients, replyTos, ccs, bccs, attachments, tags) or a property.
     *
     * An empty value (null, false, '' or []) of a config, address or list key sets nothing.
     *
     * @return $this
     *
     * @throws ConfigException  An unknown key or a value of the wrong shape (it was a TypeError
     *                          or a warning before 2.1.0).
     */
    public function set(string $key, mixed $value)
    {
        switch ($key) {
            case 'content':
            case 'smtp':
            case 'dkim':
            case 'mailchimp':
                if (null !== ($data = $this->listOf($key, $value))) {
                    match ($key) {
                        'content' => $this->setContent($data),
                        'smtp' => $this->setSMTP($data),
                        'dkim' => $this->setDKIM($data),
                        'mailchimp' => $this->setMailchimp($data),
                    };
                }
                break;

            case 'from':
            case 'noReply':
            case 'recipient':
            case 'replyTo':
            case 'cc':
            case 'bcc':
                if (null !== ($person = $this->person($key, $value))) {
                    match ($key) {
                        'from' => $this->setFrom(...$person),
                        'noReply' => $this->setNoReply(...$person),
                        'recipient' => $this->addRecipient(...$person),
                        'replyTo' => $this->addReplyTo(...$person),
                        'cc' => $this->addCc(...$person),
                        'bcc' => $this->addBcc(...$person),
                    };
                }
                break;

            case 'recipients':
            case 'replyTos':
            case 'ccs':
            case 'bccs':
            case 'attachments':
            case 'tags':
                if (null !== ($list = $this->listOf($key, $value))) {
                    match ($key) {
                        'recipients' => $this->addRecipients($list),
                        'replyTos' => $this->addReplyTos($list),
                        'ccs' => $this->addCcs($list),
                        'bccs' => $this->addBccs($list),
                        'attachments' => $this->addAttachments($list),
                        'tags' => $this->addTags($list),
                    };
                }
                break;

            default:
                if (property_exists($this, $key) === false) {
                    throw new ConfigException('Property ' . $key . ' does not exist in ' . get_class($this));
                }

                try {
                    $this->{$key} = $value;
                } catch (\TypeError $e) {
                    throw new ConfigException('Invalid value for "' . $key . '": ' . get_debug_type($value) . ' given', 0, $e);
                }
                break;
        }

        return $this;
    }

    /**
     * Switch to SMTP and set its config keys (host, port, secure, auth, user, pass).
     *
     * @param array<string, mixed>  $data
     * @return $this
     */
    public function setSMTP(array $data)
    {
        $this->type = 'smtp';
        $this->smtp->setProperties($data);
        return $this;
    }

    /**
     * Set the DKIM keys (domain, selector, private, passphrase) and switch to SMTP.
     *
     * @param array<string, mixed>  $data
     * @return $this
     */
    public function setDKIM(array $data)
    {
        $this->type = 'smtp';
        $this->dkim->setProperties($data);
        return $this;
    }

    /**
     * Switch to Mailchimp Transactional and set its keys (apiKey, user, track_opens...).
     * It switches even without an apiKey: check() then refuses the mail unless
     * useFallback is on. Call it only when there is a key.
     *
     * @param array<string, mixed>  $data
     * @return $this
     */
    public function setMailchimp(array $data)
    {
        $this->type = 'mailchimp';
        $this->mailchimp->setProperties($data);
        return $this;
    }

    /**
     * Set the content keys (isHtml, content, template, replacements, altBodyFormatter...).
     *
     * @param array<string, mixed>  $data
     * @return $this
     */
    public function setContent(array $data)
    {
        $this->content->setProperties($data);
        return $this;
    }

    /**
     * The sender; an empty email (after cleaning) sets nothing.
     *
     * @return $this
     */
    public function setFrom(string $email, string $name = '')
    {
        if ($address = $this->checkAddress($email, $name)) {
            $this->from = $address;
        }
        return $this;
    }

    /**
     * @param array<mixed>  $people  Each ['email' => string, 'name' => string], or empty.
     * @return $this
     *
     * @throws ConfigException  An entry that is not an array with an "email" string.
     */
    public function addRecipients(array $people)
    {
        foreach ($people as $person) {
            if (null !== ($person = $this->person('recipients', $person))) {
                $this->addRecipient(...$person);
            }
        }
        return $this;
    }

    /**
     * Add a To address; an empty email (after cleaning) adds nothing.
     *
     * @return $this
     */
    public function addRecipient(string $email, string $name = '')
    {
        if ($address = $this->checkAddress($email, $name)) {
            $this->recipients[] = $address;
        }
        return $this;
    }

    /**
     * Replace the reply-to addresses with this one and refuse any later addReplyTo().
     *
     * @return $this
     */
    public function setNoReply(string $email, string $name = 'No Reply')
    {
        $this->noReply = true;

        $this->replyTos = [];
        if ($address = $this->checkAddress($email, $name)) {
            $this->replyTos[] = $address;
        }
        return $this;
    }

    /**
     * @param array<mixed>  $people  Each ['email' => string, 'name' => string], or empty.
     * @return $this
     *
     * @throws ConfigException  An entry that is not an array with an "email" string, or a noReply is set.
     */
    public function addReplyTos(array $people)
    {
        foreach ($people as $person) {
            if (null !== ($person = $this->person('replyTos', $person))) {
                $this->addReplyTo(...$person);
            }
        }
        return $this;
    }

    /**
     * Add a Reply-To address; an empty email (after cleaning) adds nothing.
     * Without one, check() uses the sender.
     *
     * @return $this
     *
     * @throws ConfigException  When setNoReply() was called.
     */
    public function addReplyTo(string $email, string $name = '')
    {
        if (true === $this->noReply) {
            throw new ConfigException('Trying to set a reply to address after setting a noReply one');
        }

        if ($address = $this->checkAddress($email, $name)) {
            $this->replyTos[] = $address;
        }
        return $this;
    }

    /**
     * @param array<mixed>  $people  Each ['email' => string, 'name' => string], or empty.
     * @return $this
     *
     * @throws ConfigException  An entry that is not an array with an "email" string.
     */
    public function addCcs(array $people)
    {
        foreach ($people as $person) {
            if (null !== ($person = $this->person('ccs', $person))) {
                $this->addCc(...$person);
            }
        }
        return $this;
    }

    /**
     * Add a Cc address; an empty email (after cleaning) adds nothing.
     *
     * @return $this
     */
    public function addCc(string $email, string $name = '')
    {
        if ($address = $this->checkAddress($email, $name)) {
            $this->ccs[] = $address;
        }
        return $this;
    }

    /**
     * @param array<mixed>  $people  Each ['email' => string, 'name' => string], or empty.
     * @return $this
     *
     * @throws ConfigException  An entry that is not an array with an "email" string.
     */
    public function addBccs(array $people)
    {
        foreach ($people as $person) {
            if (null !== ($person = $this->person('bccs', $person))) {
                $this->addBcc(...$person);
            }
        }
        return $this;
    }

    /**
     * Add a Bcc address; an empty email (after cleaning) adds nothing.
     *
     * @return $this
     */
    public function addBcc(string $email, string $name = '')
    {
        if ($address = $this->checkAddress($email, $name)) {
            $this->bccs[] = $address;
        }
        return $this;
    }

    /**
     * @param array<mixed>  $attachments  Each an array: path, and the optional name, type, disposition (strings).
     * @return $this
     *
     * @throws ConfigException  An entry that is not an array of strings.
     */
    public function addAttachments(array $attachments)
    {
        foreach ($attachments as $attachment) {
            if (!\is_array($attachment)) {
                throw new ConfigException('"attachments" needs a list of arrays (path, name, type, disposition): ' . get_debug_type($attachment) . ' given');
            }

            try {
                $this->addAttachment($attachment['path'] ?? '', $attachment['name'] ?? '', $attachment['encoding'] ?? '', $attachment['type'] ?? '', $attachment['disposition'] ?? '');
            } catch (\TypeError $e) {
                throw new ConfigException('"attachments" needs string values (path, name, type, disposition)', 0, $e);
            }
        }
        return $this;
    }

    /**
     * Attach a file from a server path; an empty path adds nothing. The file is read at send().
     *
     * @param string  $name         The file name shown; the file's own when empty.
     * @param string  $encoding     Not used: symfony/mime picks it (removed in 3.0.0).
     * @param string  $type         The MIME type; application/octet-stream when empty.
     * @param string  $disposition  attachment (default) or inline (embedded).
     * @return $this
     */
    public function addAttachment(string $path, string $name = '', string $encoding = '', string $type = '', string $disposition = '')
    {
        if ($attachment = $this->checkAttachment($path, $name, $encoding, $type, $disposition)) {
            $this->attachments[] = $attachment;
        }
        return $this;
    }

    /**
     * @param array<mixed>  $tags  Strings.
     * @return $this
     *
     * @throws ConfigException  A tag that is not a string.
     */
    public function addTags(array $tags)
    {
        foreach ($tags as $tag) {
            if (!\is_string($tag)) {
                throw new ConfigException('"tags" needs a list of strings: ' . get_debug_type($tag) . ' given');
            }

            $this->addTag($tag);
        }
        return $this;
    }

    /**
     * Add a Mailchimp tag (X-MC-Tags); an empty tag adds nothing.
     *
     * @return $this
     */
    public function addTag(string $tag)
    {
        if ('' !== $tag) {
            $this->tags[] = $tag;
        }
        return $this;
    }

    /**
     * Send with the highest priority.
     *
     * @return $this
     */
    public function setAsImportant()
    {
        $this->important = true;
        return $this;
    }

    /**
     * Check the configuration and fill in its defaults (SMTP host and DKIM domain
     * from the domain, the reply-to from the sender); with useFallback, move to the
     * next transport when one is not usable. send() calls it.
     *
     * @throws ConfigException
     */
    public function check(): void
    {
        if ('mailchimp' !== $this->type) {
            if (empty($this->from)) {
                throw new ConfigException('Missing "from" Email email@domain.tld');
            }

            if ('' === $this->domain) {
                throw new ConfigException('Missing "domain" Sender domain (domain.tld)');
            }

            if ('' === $this->smtp->host) {
                $this->smtp->host = $this->domain;
            }

            if ('' === $this->dkim->domain) {
                $this->dkim->domain = $this->domain;
            }

            // the signature's i= tag is an address, not a display name
            if ('' === $this->dkim->identity) {
                $this->dkim->identity = $this->from->email;
            }

            if (empty($this->replyTos)) {
                $this->addReplyTo($this->from->email, $this->from->name);
            }
        }

        if ('' === $this->subject) {
            throw new ConfigException('No Subject for this email');
        }

        // with a fallback, a config that fails its check rules its transport out (the
        // error used to be swallowed, leaving the invalid transport in use); without
        // one, it stops the mail
        foreach ([$this->smtp, $this->dkim, $this->mailchimp] as $config) {
            try {
                $config->check();
            } catch (ConfigException $e) {
                if (false === $this->useFallback) {
                    throw $e;
                }

                $config->valid = false;
            }
        }

        if ('mailchimp' === $this->type) {
            if (false === $this->mailchimp->valid || false === $this->canUseMailchimp()) {
                $this->mailchimp->valid = false;
                $this->mailchimp->use = false;

                if (false === $this->useFallback) {
                    throw new ConfigException('Mailchimp needs an API key and symfony/mailchimp-mailer');
                }

                $this->type = 'smtp';
                $this->check();
                return;
            }
        }

        if ('smtp' === $this->type) {
            if (false === $this->smtp->valid || false === $this->canUseSmtp()) {
                $this->smtp->valid = false;
                $this->smtp->use = false;

                if (false === $this->useFallback) {
                    throw new ConfigException('SMTP needs a complete config (host, and user + pass when auth is on)');
                }

                $this->type = 'mail';
                $this->check();
                return;
            }
        }

        if ('mail' === $this->type && false === $this->canUseNativeMailer()) {
            throw new ConfigException('Native mail() function is required to use Mail features');
        }

        if (false === $this->isMailerAvailable()) {
            throw new ConfigException('No mailer available to send the message !');
        }
    }

    /**
     * @throws ConfigException     the config or an address
     * @throws SmtpException       an smtp / sendmail / native transport failure
     * @throws MailchimpException  a Mandrill failure (a rejected recipient is one)
     * @throws Exception           anything else (an unreadable attachment...)
     *
     * ConfigException extends \LogicException, not Exception: catch both.
     *
     * @return void
     */
    public function send()
    {
        $this->check();
        $this->content->check();

        $email = (new EmailBuilder())->build($this);

        // a bad key is a ConfigException, raised before the try; signing reads the
        // whole body (attachments included), so it runs inside the try
        $signer = (true === $this->dkim->valid && 'mailchimp' !== $this->type) ? $this->signer() : null;

        try {
            if (null !== $signer) {
                $email = $signer->sign($email);
            }

            $sent = $this->createTransport((new DsnBuilder())->build($this))->send($email);
        } catch (TransportExceptionInterface $e) {
            if ('mailchimp' === $this->type) {
                throw new MailchimpException($e->getMessage(), (int) $e->getCode(), $e);
            }

            throw new SmtpException($e->getMessage(), (int) $e->getCode(), $e);
        } catch (Exception $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new Exception($e->getMessage(), (int) $e->getCode(), $e);
        }

        if (null !== $sent && '' !== ($debug = trim($sent->getDebug()))) {
            if ($this->DebugInfos) {
                $this->DebugInfos[] = '';
            }

            $this->DebugInfos = array_merge($this->DebugInfos, preg_split('/\r?\n/', $debug));
        }
    }

    /**
     * The transport of a DSN (symfony/mailer's factories, the Mailchimp bridge
     * when installed). Overridden by the tests with an in-memory transport.
     */
    protected function createTransport(string $dsn): TransportInterface
    {
        return Transport::fromDsn($dsn);
    }

    /**
     * @throws ConfigException  An unreadable key or a wrong passphrase.
     */
    protected function signer(): DkimSigner
    {
        try {
            return new DkimSigner(
                $this->dkim->private,
                $this->dkim->domain,
                $this->dkim->selector,
                ['headers_to_ignore' => []],
                $this->dkim->passphrase,
            );
        } catch (\Throwable $e) {
            throw new ConfigException('DKIM: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * @return bool
     */
    protected function isMailerAvailable()
    {
        return true === $this->canUseSmtp() || true === $this->canUseNativeMailer() || true === $this->canUseMailchimp();
    }

    /**
     * The cleaned address, or null when its email is empty.
     */
    protected function checkAddress(string $email, string $name = ''): ?Address
    {
        $address = new Address($email, $name);

        if ('' === $address->email) {
            $address = null;
        }

        return $address;
    }

    /**
     * The attachment, or null when its path is empty.
     */
    protected function checkAttachment(string $path, string $name = '', string $encoding = '', string $type = '', string $disposition = ''): ?Attachment
    {
        $attachment = new Attachment($path, $name, $encoding, $type, $disposition);

        if ('' === $attachment->path) {
            $attachment = null;
        }

        return $attachment;
    }

    /** Whether symfony/mailer has its SMTP transport. */
    protected function canUseSmtp(): bool
    {
        return \class_exists(EsmtpTransport::class);
    }

    /** Whether symfony/mailchimp-mailer is installed. */
    protected function canUseMailchimp(): bool
    {
        return \class_exists(MandrillTransportFactory::class);
    }

    /** Whether PHP's mail() is available. */
    protected function canUseNativeMailer(): bool
    {
        return \function_exists('mail');
    }

    /**
     * An address value of set() or of a list: [email, name], or null when empty.
     *
     * @return array{0: string, 1: string}|null
     *
     * @throws ConfigException  Not an array with an "email" string and an optional "name" string.
     */
    private function person(string $key, mixed $value): ?array
    {
        if (null === $value || false === $value || '' === $value || [] === $value) {
            return null;
        }

        if (!\is_array($value) || !isset($value['email']) || !\is_string($value['email']) || !\is_string($value['name'] ?? '')) {
            throw new ConfigException('"' . $key . '" needs an array with an "email" string and an optional "name" string');
        }

        return [$value['email'], $value['name'] ?? ''];
    }

    /**
     * An array value of set(), or null when empty (null, false or '').
     *
     * @return array<mixed>|null
     *
     * @throws ConfigException  Not an array.
     */
    private function listOf(string $key, mixed $value): ?array
    {
        if (null === $value || false === $value || '' === $value) {
            return null;
        }

        if (!\is_array($value)) {
            throw new ConfigException('"' . $key . '" needs an array: ' . get_debug_type($value) . ' given');
        }

        return $value;
    }
}
