<?php

declare(strict_types=1);

namespace JDZ\Mailer\Tests;

use PHPUnit\Framework\TestCase;
use JDZ\Mailer\Address;

class AddressTest extends TestCase
{
    public function testToStringWithName(): void
    {
        $address = new Address('john@example.com', 'John Doe');

        $this->assertEquals('John Doe <john@example.com>', (string) $address);
    }

    public function testToStringWithoutName(): void
    {
        $address = new Address('john@example.com');

        $this->assertEquals('john@example.com', (string) $address);
    }

    public function testCleansNewlines(): void
    {
        $address = new Address("john@example.com\r\n", "John\nDoe");

        $this->assertEquals('john@example.com', $address->email);
        $this->assertEquals('JohnDoe', $address->name);
    }

    public function testCleansEncodedNewlines(): void
    {
        $address = new Address('john%0A@example.com', 'John%0DDoe');

        $this->assertEquals('john@example.com', $address->email);
        $this->assertEquals('JohnDoe', $address->name);
    }

    /** 2.1.0: the form feed is trimmed on every PHP version (8.6 trim() does it, 8.2–8.5 did not) */
    public function testTrimsAFormFeed(): void
    {
        $address = new Address("john@example.com\f", "\fJohn");

        $this->assertSame('john@example.com', $address->email);
        $this->assertSame('John', $address->name);
    }

    public function testTrimsWhitespace(): void
    {
        $address = new Address('  john@example.com  ', '  John  ');

        $this->assertEquals('john@example.com', $address->email);
        $this->assertEquals('John', $address->name);
    }
}
