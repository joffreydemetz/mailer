<?php

declare(strict_types=1);

namespace JDZ\Mailer\Tests\AltBody;

use PHPUnit\Framework\TestCase;
use JDZ\Mailer\AltBody\BasicAltBody;

class BasicAltBodyTest extends TestCase
{
    private BasicAltBody $converter;

    protected function setUp(): void
    {
        $this->converter = new BasicAltBody();
    }

    public function testStripsHtmlTags(): void
    {
        $result = $this->converter->convert('<p>Hello <strong>World</strong></p>');

        $this->assertEquals('Hello World', $result);
    }

    public function testStripsHeadSection(): void
    {
        $html = '<html><head><title>Title</title><style>body{}</style></head><body>Content</body></html>';

        $result = $this->converter->convert($html);

        $this->assertStringNotContainsString('Title', $result);
        $this->assertStringNotContainsString('body{}', $result);
        $this->assertStringContainsString('Content', $result);
    }

    public function testStripsScriptTags(): void
    {
        $html = '<div>Text<script>alert("xss")</script>More</div>';

        $result = $this->converter->convert($html);

        $this->assertStringNotContainsString('alert', $result);
        $this->assertStringContainsString('Text', $result);
        $this->assertStringContainsString('More', $result);
    }

    public function testDecodesHtmlEntities(): void
    {
        $result = $this->converter->convert('<p>Caf&eacute; &amp; bistro</p>');

        $this->assertStringContainsString('Café', $result);
        $this->assertStringContainsString('&', $result);
    }

    public function testTrimsResult(): void
    {
        $result = $this->converter->convert('   <p>  Hello  </p>   ');

        $this->assertEquals('Hello', $result);
    }

    /** 2.1.0: on every PHP version (8.6 trim() does it, 8.2–8.5 did not) */
    public function testTrimsAFormFeed(): void
    {
        $this->assertSame('Hello', $this->converter->convert("\f<p>Hello</p>\f"));
    }

    /** 2.1.0: a failed head/style/script strip keeps the text (it gave '' and a deprecation) */
    public function testABacktrackLimitKeepsTheText(): void
    {
        $limit = ini_get('pcre.backtrack_limit');
        ini_set('pcre.backtrack_limit', '10');

        try {
            $result = $this->converter->convert('<style>' . str_repeat('a', 200) . '</style><p>Hello</p>');
        } finally {
            ini_set('pcre.backtrack_limit', (string) $limit);
        }

        $this->assertStringContainsString('Hello', $result);
    }

    public function testEmptyStringReturnsEmpty(): void
    {
        $this->assertEquals('', $this->converter->convert(''));
    }
}
