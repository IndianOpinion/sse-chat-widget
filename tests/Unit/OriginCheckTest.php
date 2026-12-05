<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use IndianOpinion\SseChatWidget\Http\OriginCheck;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Case 12 at the class level: hostile and odd spellings of Origin and
 * Referer. The site is https://example.org with one extra allowed origin.
 */
final class OriginCheckTest extends TestCase
{
    private function check(): OriginCheck
    {
        return OriginCheck::forSite('https://example.org', ['https://partner.example:8443']);
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function origins(): array
    {
        return [
            'site origin' => ['https://example.org', true],
            'upper case' => ['HTTPS://EXAMPLE.ORG', true],
            'default port spelled out' => ['https://example.org:443', true],
            'extra origin with its port' => ['https://partner.example:8443', true],
            'userinfo before the site host' => ['https://evil.com@example.org', false],
            'user and password' => ['https://user:pass@example.org', false],
            'empty userinfo' => ['https://@example.org', false],
            'site host as userinfo' => ['https://example.org@evil.com', false],
            'backslash before at' => ['https://example.org\\@evil.com', false],
            'backslash after evil host' => ['https://evil.com\\@example.org', false],
            'percent-encoded at' => ['https://evil.com%40example.org', false],
            'other scheme' => ['http://example.org', false],
            'other port' => ['https://example.org:8443', false],
            'extra origin without its port' => ['https://partner.example', false],
            'port zero' => ['https://example.org:0', false],
            'port out of range' => ['https://example.org:65979', false],
            'empty port' => ['https://example.org:', false],
            'two ports' => ['https://example.org:443:443', false],
            'trailing slash' => ['https://example.org/', false],
            'path' => ['https://example.org/page', false],
            'query' => ['https://example.org?x=1', false],
            'fragment' => ['https://example.org#x', false],
            'suffix host' => ['https://example.org.evil.com', false],
            'prefix host' => ['https://evilexample.org', false],
            'trailing dot' => ['https://example.org.', false],
            'percent-encoded host' => ['https://ex%61mple.org', false],
            'space in host' => ['https://example .org', false],
            'missing slashes' => ['https:example.org', false],
            'three slashes' => ['https:///example.org', false],
            'scheme-relative' => ['//example.org', false],
            'bare host' => ['example.org', false],
            'opaque null origin' => ['null', false],
            'ftp' => ['ftp://example.org', false],
            'javascript' => ['javascript://example.org', false],
            'newline injected' => ["https://example.org\nhttps://evil.com", false],
        ];
    }

    #[DataProvider('origins')]
    public function testOriginHeader(string $origin, bool $expected): void
    {
        self::assertSame($expected, $this->check()->passes($origin, null));
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function referers(): array
    {
        return [
            'site page' => ['https://example.org/some/post/', true],
            'site root with no path' => ['https://example.org', true],
            'site page with query' => ['https://example.org/?p=12', true],
            'default port spelled out' => ['https://example.org:443/x', true],
            'extra origin page' => ['https://partner.example:8443/embed', true],
            'userinfo before the site host' => ['https://evil.com@example.org/page', false],
            'user and password' => ['https://user:pass@example.org/page', false],
            'site host as userinfo' => ['https://example.org@evil.com/page', false],
            'backslash before at' => ['https://example.org\\@evil.com/page', false],
            'other scheme' => ['http://example.org/page', false],
            'other port' => ['http://example.org:8080/x', false],
            'https on another port' => ['https://example.org:8443/x', false],
            'extra origin without its port' => ['https://partner.example/embed', false],
            'suffix host' => ['https://example.org.evil.com/page', false],
            'site URL in the path of another host' => ['https://evil.com/https://example.org/', false],
            'site URL in the query of another host' => ['https://evil.com/?r=https://example.org', false],
            'scheme-relative' => ['//example.org/page', false],
            'not a URL' => ['example.org/page', false],
        ];
    }

    #[DataProvider('referers')]
    public function testRefererHeader(string $referer, bool $expected): void
    {
        self::assertSame($expected, $this->check()->passes(null, $referer));
    }

    public function testOriginWinsOverReferer(): void
    {
        self::assertFalse($this->check()->passes('https://evil.com', 'https://example.org/page'));
        self::assertFalse($this->check()->passes('https://evil.com@example.org', 'https://example.org/page'));
        self::assertTrue($this->check()->passes('https://example.org', 'https://evil.com/page'));
    }

    public function testNoHeadersFail(): void
    {
        self::assertFalse($this->check()->passes(null, null));
        self::assertFalse($this->check()->passes('', ''));
    }

    public function testNormaliseKeepsConfiguredUrlsWorking(): void
    {
        self::assertSame('https://example.org', OriginCheck::normalise('https://example.org/'));
        self::assertSame('https://example.org', OriginCheck::normalise('https://Example.org/blog/'));
        self::assertSame('http://localhost:8080', OriginCheck::normalise('http://localhost:8080'));
        self::assertSame('https://[2001:db8::1]', OriginCheck::normalise('https://[2001:DB8::1]:443/'));
        self::assertNull(OriginCheck::normalise('https://user@example.org'));
        self::assertNull(OriginCheck::normalise('ftp://example.org'));
        self::assertNull(OriginCheck::normalise(''));
    }

    public function testSiteUrlWithUserinfoAllowsNothing(): void
    {
        $check = OriginCheck::forSite('https://user@example.org', []);
        self::assertFalse($check->passes('https://example.org', null));
    }
}
