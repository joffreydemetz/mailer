<?php

declare(strict_types=1);

namespace JDZ\Mailer\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use JDZ\Mailer\Mailer;
use JDZ\Mailer\Address;
use JDZ\Mailer\Exception\ConfigException;

class MailerTest extends TestCase
{
    /**
     * A mailer whose transports can be taken away: 'mailchimp', 'smtp', 'mail'.
     */
    private function mailer(string ...$unavailable): Mailer
    {
        return new class ($unavailable) extends Mailer {
            public function __construct(private array $unavailable)
            {
                parent::__construct();
            }

            protected function canUseMailchimp(): bool
            {
                return !in_array('mailchimp', $this->unavailable, true) && parent::canUseMailchimp();
            }

            protected function canUseSmtp(): bool
            {
                return !in_array('smtp', $this->unavailable, true) && parent::canUseSmtp();
            }

            protected function canUseNativeMailer(): bool
            {
                return !in_array('mail', $this->unavailable, true) && parent::canUseNativeMailer();
            }
        };
    }

    /**
     * A mailer that passes check() as a native mail.
     */
    private function ready(string ...$unavailable): Mailer
    {
        $mailer = $this->mailer(...$unavailable);
        $mailer->domain = 'example.com';
        $mailer->subject = 'Your order';
        $mailer->setFrom('site@example.com', 'Site');

        return $mailer;
    }

    public function testSetFrom(): void
    {
        $mailer = new Mailer();
        $result = $mailer->setFrom('john@example.com', 'John');

        $this->assertInstanceOf(Address::class, $mailer->from);
        $this->assertEquals('john@example.com', $mailer->from->email);
        $this->assertEquals('John', $mailer->from->name);
        $this->assertSame($mailer, $result);
    }

    public function testSetFromIgnoresEmptyEmail(): void
    {
        $mailer = new Mailer();
        $mailer->setFrom('', 'Name');

        $this->assertNull($mailer->from);
    }

    public function testAddRecipient(): void
    {
        $mailer = new Mailer();
        $mailer->addRecipient('alice@example.com', 'Alice');
        $mailer->addRecipient('bob@example.com', 'Bob');

        $this->assertCount(2, $mailer->recipients);
        $this->assertEquals('alice@example.com', $mailer->recipients[0]->email);
        $this->assertEquals('bob@example.com', $mailer->recipients[1]->email);
    }

    public function testAddReplyTo(): void
    {
        $mailer = new Mailer();
        $result = $mailer->addReplyTo('reply@example.com', 'Reply');

        $this->assertCount(1, $mailer->replyTos);
        $this->assertSame($mailer, $result);
    }

    public function testSetNoReplyClearsReplyTos(): void
    {
        $mailer = new Mailer();
        $mailer->setNoReply('noreply@example.com', 'No Reply');

        $this->assertCount(1, $mailer->replyTos);
        $this->assertEquals('noreply@example.com', $mailer->replyTos[0]->email);
    }

    public function testAddReplyToAfterNoReplyThrows(): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('noReply');

        $mailer = new Mailer();
        $mailer->setNoReply('noreply@example.com');
        $mailer->addReplyTo('reply@example.com');
    }

    public function testAddAttachment(): void
    {
        $mailer = new Mailer();
        $mailer->addAttachment('/path/file.pdf', 'doc.pdf');

        $this->assertCount(1, $mailer->attachments);
        $this->assertEquals('/path/file.pdf', $mailer->attachments[0]->path);
    }

    public function testAddAttachmentIgnoresEmptyPath(): void
    {
        $mailer = new Mailer();
        $mailer->addAttachment('');

        $this->assertEmpty($mailer->attachments);
    }

    public function testAddTag(): void
    {
        $mailer = new Mailer();
        $mailer->addTag('newsletter');
        $mailer->addTag('');

        $this->assertCount(1, $mailer->tags);
        $this->assertEquals('newsletter', $mailer->tags[0]);
    }

    public function testSetProperties(): void
    {
        $mailer = new Mailer();
        $mailer->setProperties([
            'domain' => 'example.com',
            'charset' => 'utf-8',
            'localMode' => true,
        ]);

        $this->assertEquals('example.com', $mailer->domain);
        $this->assertTrue($mailer->localMode);
    }

    public function testSetInvalidPropertyThrows(): void
    {
        $this->expectException(ConfigException::class);

        $mailer = new Mailer();
        $mailer->set('nonexistent', 'value');
    }

    /** 2.1.0: an empty value is "none" (false used to be a TypeError, as in examples/mail.php) */
    public function testAnEmptyAddressValueSetsNothing(): void
    {
        $mailer = new Mailer();
        $mailer->setProperties(['noReply' => false, 'from' => null, 'cc' => [], 'recipient' => '']);

        $this->assertNull($mailer->from);
        $this->assertSame([], $mailer->ccs);
        $this->assertSame([], $mailer->recipients);

        $mailer->addReplyTo('reply@example.com');
        $this->assertCount(1, $mailer->replyTos);
    }

    public static function badValues(): iterable
    {
        yield 'from as a string' => ['from', 'john@example.com', '"from"'];
        yield 'noReply without email' => ['noReply', ['name' => 'No Reply'], '"noReply"'];
        yield 'recipient email not a string' => ['recipient', ['email' => ['x']], '"recipient"'];
        yield 'recipients as a string' => ['recipients', 'john@example.com', '"recipients"'];
        yield 'one of the ccs without email' => ['ccs', [['email' => 'a@example.com'], ['name' => 'B']], '"ccs"'];
        yield 'attachments as a string' => ['attachments', '/tmp/x.pdf', '"attachments"'];
        yield 'tags as a string' => ['tags', 'news', '"tags"'];
        yield 'subject as an array' => ['subject', ['x'], '"subject"'];
        yield 'localMode as an array' => ['localMode', [], '"localMode"'];
        yield 'smtp as a string' => ['smtp', 'smtp.example.com', '"smtp"'];
        yield 'localMode as another word' => ['localMode', 'maybe', '"localMode"'];
        yield 'smtp auth as a number' => ['smtp', ['auth' => 2], '"auth"'];
        yield 'smtp as a list' => ['smtp', ['smtp.example.com'], 'Property 0'];
        yield 'an attachment name as an array' => ['attachments', [['path' => '/x', 'name' => ['a']]], '"attachments"'];
        yield 'smtp port with a unit' => ['smtp', ['port' => '587 tls'], '"port"'];
        yield 'smtp port not a number' => ['smtp', ['port' => 'abc'], '"port"'];
    }

    /** 2.1.0: a ConfigException naming the key (a TypeError or a warning before) */
    #[DataProvider('badValues')]
    public function testAValueOfTheWrongShapeIsAConfigException(string $key, mixed $value, string $named): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage($named);

        (new Mailer())->set($key, $value);
    }

    public static function textValues(): iterable
    {
        yield 'a port' => ['port', '587', 587];
        yield 'a switch on' => ['auth', '1', true];
        yield 'a switch on, as a word' => ['auth', 'true', true];
        yield 'a switch off' => ['auth', '0', false];
        yield 'a switch off, as a word' => ['auth', 'off', false];
        // "false" was true: a text that is not empty
        yield 'a switch off, as "false"' => ['auth', 'false', false];
        yield 'an empty switch' => ['auth', '', false];
        yield 'a user that is a number' => ['user', 42, '42'];
        yield 'no secure' => ['secure', false, ''];
    }

    /** 3.0.0: an .env or a YAML file gives text: it takes the type of the property */
    #[DataProvider('textValues')]
    public function testAConfigValueTakesTheTypeOfItsProperty(string $key, mixed $value, mixed $expected): void
    {
        $mailer = (new Mailer())->setSMTP([$key => $value]);

        $this->assertSame($expected, $mailer->smtp->get($key));
    }

    public function testAPropertyOfTheMailerTakesItsTypeToo(): void
    {
        $mailer = (new Mailer())->setProperties(['localMode' => 'false', 'useFallback' => '1', 'subject' => 12]);

        $this->assertSame([false, true, '12'], [$mailer->localMode, $mailer->useFallback, $mailer->subject]);
    }

    public static function removedKeys(): iterable
    {
        yield 'language' => ['language', 'fr'];
        yield 'smtp debug' => ['smtp', ['debug' => 2]];
        yield 'dkim identity' => ['dkim', ['identity' => 'site@example.com']];
        yield 'mailchimp tags' => ['mailchimp', ['tags' => ['x']]];
        yield 'content style' => ['content', ['style' => 'x']];
    }

    /** 3.0.0: the keys that did nothing are gone */
    #[DataProvider('removedKeys')]
    public function testARemovedKeyIsRefused(string $key, mixed $value): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('does not exist');

        (new Mailer())->set($key, $value);
    }

    /** 3.0.0: a 2.x call that gives the encoding third would send the type as the disposition */
    public function testACallWithTheOldEncodingArgumentIsRefused(): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('"application/pdf" given');

        (new Mailer())->addAttachment('/path/file.pdf', 'doc.pdf', '', 'application/pdf');
    }

    public function testSetSMTPChangesType(): void
    {
        $mailer = new Mailer();
        $mailer->setSMTP(['host' => 'smtp.test.com', 'user' => 'u', 'pass' => 'p']);

        $this->assertEquals('smtp', $mailer->type);
        $this->assertTrue($mailer->smtp->use);
    }

    public function testSetMailchimpChangesType(): void
    {
        $mailer = new Mailer();
        $mailer->setMailchimp(['apiKey' => 'test-key']);

        $this->assertEquals('mailchimp', $mailer->type);
    }

    public function testANewMailerTurnsItsContentIntoPlainTextWithTheBasicFormatter(): void
    {
        $mailer = new Mailer();
        $mailer->setContent(['content' => '<p>Fish &amp; chips</p>']);
        $mailer->content->check();

        $this->assertSame(['Fish & chips', ''], [$mailer->content->Body, $mailer->content->AltBody]);
    }

    public static function setKeys(): array
    {
        $addresses = static fn(array $list): array => array_map('strval', $list);

        return [
            'content' => ['content', ['isHtml' => true, 'content' => '<p>Hi</p>'], static fn(Mailer $m) => [$m->content->isHtml, $m->content->content], [true, '<p>Hi</p>']],
            'smtp' => ['smtp', ['host' => 'smtp.example.com'], static fn(Mailer $m) => [$m->type, $m->smtp->use, $m->smtp->host], ['smtp', true, 'smtp.example.com']],
            'dkim' => ['dkim', ['selector' => 'mail'], static fn(Mailer $m) => [$m->type, $m->dkim->use, $m->dkim->selector], ['smtp', true, 'mail']],
            'mailchimp' => ['mailchimp', ['apiKey' => 'md-key'], static fn(Mailer $m) => [$m->type, $m->mailchimp->use, $m->mailchimp->apiKey], ['mailchimp', true, 'md-key']],
            'from' => ['from', ['email' => 'site@example.com', 'name' => 'Site'], static fn(Mailer $m) => (string) $m->from, 'Site <site@example.com>'],
            'from without a name' => ['from', ['email' => 'site@example.com'], static fn(Mailer $m) => (string) $m->from, 'site@example.com'],
            'noReply' => ['noReply', ['email' => 'robot@example.com', 'name' => 'Robot'], static fn(Mailer $m) => $addresses($m->replyTos), ['Robot <robot@example.com>']],
            'recipient' => ['recipient', ['email' => 'ann@example.com', 'name' => 'Ann'], static fn(Mailer $m) => $addresses($m->recipients), ['Ann <ann@example.com>']],
            'replyTo' => ['replyTo', ['email' => 'help@example.com'], static fn(Mailer $m) => $addresses($m->replyTos), ['help@example.com']],
            'cc' => ['cc', ['email' => 'cy@example.com', 'name' => 'Cy'], static fn(Mailer $m) => $addresses($m->ccs), ['Cy <cy@example.com>']],
            'bcc' => ['bcc', ['email' => 'audit@example.com'], static fn(Mailer $m) => $addresses($m->bccs), ['audit@example.com']],
            'recipients' => ['recipients', [['email' => 'ann@example.com', 'name' => 'Ann'], ['email' => 'bob@example.com'], ['email' => '']], static fn(Mailer $m) => $addresses($m->recipients), ['Ann <ann@example.com>', 'bob@example.com']],
            'replyTos' => ['replyTos', [['email' => 'help@example.com', 'name' => 'Help'], ['email' => 'sales@example.com']], static fn(Mailer $m) => $addresses($m->replyTos), ['Help <help@example.com>', 'sales@example.com']],
            'ccs' => ['ccs', [['email' => 'cy@example.com'], ['email' => 'dee@example.com', 'name' => 'Dee']], static fn(Mailer $m) => $addresses($m->ccs), ['cy@example.com', 'Dee <dee@example.com>']],
            'bccs' => ['bccs', [['email' => 'audit@example.com'], ['email' => 'log@example.com']], static fn(Mailer $m) => $addresses($m->bccs), ['audit@example.com', 'log@example.com']],
            'attachments' => [
                'attachments',
                [['path' => '/files/a.pdf', 'name' => 'a.pdf', 'type' => 'application/pdf', 'disposition' => 'inline'], ['path' => '/files/b.bin'], ['name' => 'no path']],
                static fn(Mailer $m) => array_map(static fn($a) => [$a->path, $a->name, $a->type, $a->disposition], $m->attachments),
                [['/files/a.pdf', 'a.pdf', 'application/pdf', 'inline'], ['/files/b.bin', '', 'application/octet-stream', 'attachment']],
            ],
            'tags' => ['tags', ['promo', '', 'weekly'], static fn(Mailer $m) => $m->tags, ['promo', 'weekly']],
            'any other property' => ['subject', 'Hello', static fn(Mailer $m) => $m->subject, 'Hello'],
        ];
    }

    #[DataProvider('setKeys')]
    public function testSetRoutesEachKey(string $key, mixed $value, \Closure $observe, mixed $expected): void
    {
        $mailer = new Mailer();
        $mailer->set($key, $value);

        $this->assertSame($expected, $observe($mailer));
    }

    public function testCheckFillsInTheDefaultsOfANativeMail(): void
    {
        $mailer = $this->ready();
        $mailer->check();

        $this->assertSame([
            'type' => 'mail',
            'smtp host' => 'example.com',
            'dkim domain' => 'example.com',
            'replyTos' => ['Site <site@example.com>'],
        ], [
            'type' => $mailer->type,
            'smtp host' => $mailer->smtp->host,
            'dkim domain' => $mailer->dkim->domain,
            'replyTos' => array_map('strval', $mailer->replyTos),
        ]);
    }

    public function testCheckKeepsExplicitSmtpDkimAndReplyToSettings(): void
    {
        $mailer = $this->ready();
        $mailer->setSMTP(['host' => 'smtp.example.net', 'user' => 'mailer', 'pass' => 'secret']);
        $mailer->setDKIM(['domain' => 'mail.example.com', 'private' => 'key', 'selector' => 'mail']);
        $mailer->addReplyTo('help@example.com', 'Help');
        $mailer->check();

        $this->assertSame([
            'type' => 'smtp',
            'smtp' => ['smtp.example.net', true],
            'dkim' => ['mail.example.com', true],
            'replyTos' => ['Help <help@example.com>'],
        ], [
            'type' => $mailer->type,
            'smtp' => [$mailer->smtp->host, $mailer->smtp->valid],
            'dkim' => [$mailer->dkim->domain, $mailer->dkim->valid],
            'replyTos' => array_map('strval', $mailer->replyTos),
        ]);
    }

    public function testAMailchimpMailNeedsNeitherFromNorDomain(): void
    {
        $mailer = $this->mailer();
        $mailer->setMailchimp(['apiKey' => 'md-key']);
        $mailer->subject = 'Newsletter';
        $mailer->check();

        $this->assertSame(
            ['type' => 'mailchimp', 'valid' => true, 'smtp host' => '', 'replyTos' => []],
            ['type' => $mailer->type, 'valid' => $mailer->mailchimp->valid, 'smtp host' => $mailer->smtp->host, 'replyTos' => $mailer->replyTos],
        );
    }

    public static function fallbacks(): array
    {
        $smtp = ['host' => 'smtp.example.com', 'user' => 'mailer', 'pass' => 'secret'];

        return [
            'mailchimp without its client -> smtp' => [['mailchimp'], static function (Mailer $m) use ($smtp): void {
                $m->setSMTP($smtp);
                $m->setMailchimp(['apiKey' => 'md-key']);
            }, ['type' => 'smtp', 'mailchimp' => false, 'smtp' => true]],
            'mailchimp without its client, no smtp config -> mail' => [['mailchimp'], static function (Mailer $m): void {
                $m->setMailchimp(['apiKey' => 'md-key']);
            }, ['type' => 'mail', 'mailchimp' => false, 'smtp' => false]],
            'smtp without its transport -> mail' => [['smtp'], static function (Mailer $m) use ($smtp): void {
                $m->setSMTP($smtp);
            }, ['type' => 'mail', 'mailchimp' => false, 'smtp' => false]],
            'smtp without a config -> mail' => [[], static function (Mailer $m): void {
                $m->type = 'smtp';
            }, ['type' => 'mail', 'mailchimp' => false, 'smtp' => false]],
            // a failed config check used to be swallowed: the transport stayed, invalid
            'smtp with missing credentials -> mail' => [[], static function (Mailer $m): void {
                $m->setSMTP(['host' => 'smtp.example.com']);
            }, ['type' => 'mail', 'mailchimp' => false, 'smtp' => false]],
            'mailchimp without an api key -> smtp' => [[], static function (Mailer $m) use ($smtp): void {
                $m->setSMTP($smtp);
                $m->setMailchimp(['apiKey' => '']);
            }, ['type' => 'smtp', 'mailchimp' => false, 'smtp' => true]],
        ];
    }

    #[DataProvider('fallbacks')]
    public function testFallbackDowngradesToTheNextTransport(array $unavailable, \Closure $configure, array $expected): void
    {
        $mailer = $this->ready(...$unavailable);
        $mailer->useFallback = true;
        $configure($mailer);
        $mailer->check();

        $this->assertSame($expected, ['type' => $mailer->type, 'mailchimp' => $mailer->mailchimp->use, 'smtp' => $mailer->smtp->use]);
    }

    public static function invalidConfigs(): array
    {
        $smtp = ['host' => 'smtp.example.com', 'user' => 'mailer', 'pass' => 'secret'];

        return [
            'no from' => [[], static fn(Mailer $m) => $m->from = null, 'Missing "from" Email email@domain.tld'],
            'no domain' => [[], static fn(Mailer $m) => $m->domain = '', 'Missing "domain" Sender domain (domain.tld)'],
            'no subject' => [[], static fn(Mailer $m) => $m->subject = '', 'No Subject for this email'],
            'smtp credentials missing' => [[], static fn(Mailer $m) => $m->setSMTP(['host' => 'smtp.example.com']), 'Username and password required when SMTP auth is set to true'],
            'dkim private key missing' => [[], static fn(Mailer $m) => $m->setDKIM(['selector' => 'mail']), 'Missing DKIM "private" key'],
            'dkim selector missing' => [[], static fn(Mailer $m) => $m->setDKIM(['private' => 'key']), 'Missing DKIM "selector" key'],
            'mailchimp api key missing' => [[], static fn(Mailer $m) => $m->setMailchimp(['use' => true]), 'Missing Api Key'],
            'mailchimp bridge missing' => [['mailchimp'], static fn(Mailer $m) => $m->setMailchimp(['apiKey' => 'md-key']), 'Mailchimp needs an API key and symfony/mailchimp-mailer'],
            'smtp transport missing' => [['smtp'], static fn(Mailer $m) => $m->setSMTP($smtp), 'SMTP needs a complete config (host, and user + pass when auth is on)'],
            'mail() missing' => [['mail'], static fn(Mailer $m) => null, 'Native mail() function is required to use Mail features'],
            'mail() missing, even with fallback' => [['mail'], static fn(Mailer $m) => $m->useFallback = true, 'Native mail() function is required to use Mail features'],
            'falling back to smtp without a from' => [[], static function (Mailer $m): void {
                $m->from = null;
                $m->useFallback = true;
                $m->setMailchimp(['apiKey' => '']);
            }, 'Missing "from" Email email@domain.tld'],
            'no transport at all' => [['mailchimp', 'smtp', 'mail'], static fn(Mailer $m) => $m->type = 'sendmail', 'No mailer available to send the message !'],
        ];
    }

    #[DataProvider('invalidConfigs')]
    public function testCheckRejects(array $unavailable, \Closure $configure, string $message): void
    {
        $mailer = $this->ready(...$unavailable);
        $configure($mailer);

        $this->expectException(ConfigException::class);
        $this->expectExceptionMessageMatches('/^' . preg_quote($message, '/') . '$/');

        $mailer->check();
    }

    public function testSendChecksTheContentBeforeAnySenderIsUsed(): void
    {
        $mailer = $this->ready();
        $mailer->addRecipient('ann@example.com');
        // an unresolvable host (RFC 2606): nothing could leave even if the order ever changed
        $mailer->setSMTP(['host' => 'smtp.invalid', 'auth' => false]);

        $this->expectException(ConfigException::class);
        $this->expectExceptionMessageMatches('/^No message content nor template was set$/');

        $mailer->send();
    }
}
