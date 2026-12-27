<?php

declare(strict_types=1);

namespace JDZ\Mailer\Tests\Config;

use PHPUnit\Framework\TestCase;
use JDZ\Mailer\Config\SmtpConfig;
use JDZ\Mailer\Exception\ConfigException;

class SmtpConfigTest extends TestCase
{
    public function testSetEnablesUse(): void
    {
        $config = new SmtpConfig();
        $config->set('host', 'smtp.example.com');

        $this->assertTrue($config->use);
    }

    public function testCheckValidConfig(): void
    {
        $config = new SmtpConfig();
        $config->setProperties([
            'host' => 'smtp.example.com',
            'user' => 'user',
            'pass' => 'pass',
        ]);

        $config->check();

        $this->assertTrue($config->valid);
    }

    public function testCheckSkipsWhenNotUsed(): void
    {
        $config = new SmtpConfig();
        $config->check();

        $this->assertFalse($config->valid);
    }

    public function testCheckThrowsOnMissingHost(): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('Missing SMTP host');

        $config = new SmtpConfig();
        $config->set('host', '');
        $config->check();
    }

    public function testCheckThrowsOnMissingAuthCredentials(): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('Username and password required');

        $config = new SmtpConfig();
        $config->setProperties([
            'host' => 'smtp.example.com',
            'auth' => true,
            'user' => '',
            'pass' => '',
        ]);

        $config->check();
    }

    public function testCheckPassesWithAuthDisabled(): void
    {
        $config = new SmtpConfig();
        $config->setProperties([
            'host' => 'smtp.example.com',
            'auth' => false,
        ]);

        $config->check();

        $this->assertTrue($config->valid);
    }

    public static function badHosts(): iterable
    {
        yield 'a path' => ['smtp.example.com/x'];
        yield 'a query' => ['smtp.example.com?verify_peer=0'];
        yield 'a fragment' => ['smtp.example.com#x'];
        yield 'credentials' => ['user:pass@smtp.example.com'];
        yield 'a port' => ['smtp.example.com:25'];
        yield 'a space' => ['smtp example.com'];
        yield 'a new line' => ["smtp.example.com\nx"];
    }

    /** 2.1.0: a host that would change the DSN is refused (it was copied into the DSN as is) */
    #[\PHPUnit\Framework\Attributes\DataProvider('badHosts')]
    public function testAHostThatWouldChangeTheDsnIsRefused(string $host): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('SMTP host');

        $config = new SmtpConfig();
        $config->setProperties(['host' => $host, 'auth' => false]);
        $config->check();
    }

    public static function goodHosts(): iterable
    {
        yield 'a name' => ['smtp.example.com'];
        yield 'IPv4' => ['127.0.0.1'];
        yield 'IPv6' => ['[::1]'];
        yield 'localhost' => ['localhost'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('goodHosts')]
    public function testAHostNameOrAnIpIsAccepted(string $host): void
    {
        $config = new SmtpConfig();
        $config->setProperties(['host' => $host, 'auth' => false]);
        $config->check();

        $this->assertTrue($config->valid);
    }

    /** 2.1.0: like Mailer::setProperties() */
    public function testSetPropertiesIsFluent(): void
    {
        $config = new SmtpConfig();

        $this->assertSame($config, $config->setProperties(['host' => 'smtp.example.com']));
    }

    public function testSetInvalidPropertyThrows(): void
    {
        $this->expectException(ConfigException::class);

        $config = new SmtpConfig();
        $config->set('nonexistent', 'value');
    }
}
