<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use IndianOpinion\SseChatWidget\Admin\SettingsPage;
use IndianOpinion\SseChatWidget\Model\CallerFactory;
use IndianOpinion\SseChatWidget\Model\ChatRequest;
use IndianOpinion\SseChatWidget\Model\ProviderAddress;
use IndianOpinion\SseChatWidget\Model\RefusedCaller;
use IndianOpinion\SseChatWidget\Model\StreamingCaller;
use IndianOpinion\SseChatWidget\Settings;
use IndianOpinion\SseChatWidget\Tests\Fakes\FakeTransport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Issue 32: the provider base URL may not point at private, loopback,
 * link-local or reserved addresses, except the documented localhost names
 * or with the sse_chat_allow_private_provider opt-in.
 */
final class ProviderAddressTest extends TestCase
{
    protected function setUp(): void
    {
        \WpStub::reset();
        update_option(Settings::KEY_OPTION, 'sk-test-key-0000');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function privateAddresses(): array
    {
        return [
            'loopback outside the documented names' => ['https://127.0.0.2:8956/v1'],
            'cloud metadata' => ['https://169.254.169.254/latest'],
            'ten slash eight' => ['https://10.0.0.5/v1'],
            '172.16 slash 12' => ['https://172.20.1.1/v1'],
            '192.168 slash 16' => ['https://192.168.1.10/v1'],
            'carrier-grade NAT' => ['https://100.64.1.1/v1'],
            'this network' => ['https://0.0.0.0/v1'],
            'multicast' => ['https://224.0.0.1/v1'],
            'IPv6 unique local' => ['https://[fd00::1]/v1'],
            'IPv6 link-local' => ['https://[fe80::1]/v1'],
            'IPv4-mapped loopback' => ['https://[::ffff:127.0.0.1]/v1'],
            'IPv4-mapped private' => ['https://[::ffff:10.0.0.1]/v1'],
            'NAT64 loopback' => ['https://[64:ff9b::7f00:1]/v1'],
        ];
    }

    #[DataProvider('privateAddresses')]
    public function testPrivateAddressesAreRefusedOnSave(string $url): void
    {
        [$values, $errors] = Settings::validate(['base_url' => $url], ['base_url' => 'https://old.example/v1']);
        self::assertArrayHasKey('base_url', $errors);
        self::assertSame('https://old.example/v1', $values['base_url']);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function allowedUrls(): array
    {
        return [
            'public hostname (not resolved on save)' => ['https://api.example.com/v1'],
            'public IPv4' => ['https://203.0.113.7/v1'],
            'public IPv6' => ['https://[2606:4700::1111]/v1'],
            'localhost over http' => ['http://localhost:11434/v1'],
            'localhost over https' => ['https://localhost:8443/v1'],
            '127.0.0.1' => ['http://127.0.0.1:11434/v1'],
            '::1' => ['http://[::1]:11434/v1'],
        ];
    }

    #[DataProvider('allowedUrls')]
    public function testPublicAndDocumentedLocalAddressesAreSaved(string $url): void
    {
        [$values, $errors] = Settings::validate(['base_url' => $url], []);
        self::assertArrayNotHasKey('base_url', $errors);
        self::assertSame($url, $values['base_url']);
    }

    public function testTheOptInAllowsAPrivateProvider(): void
    {
        add_filter('sse_chat_allow_private_provider', static fn (): bool => true);
        [$values, $errors] = Settings::validate(['base_url' => 'https://10.0.0.5/v1'], []);
        self::assertSame([], $errors);
        self::assertSame('https://10.0.0.5/v1', $values['base_url']);
    }

    public function testOnlyTrueOptsIn(): void
    {
        add_filter('sse_chat_allow_private_provider', static fn (): string => 'yes');
        self::assertFalse(ProviderAddress::allowPrivate());
    }

    public function testAHostnameThatResolvesPrivateIsRefusedAtCallTime(): void
    {
        $factory = new CallerFactory(
            new Settings(['base_url' => 'https://llm.internal.example/v1', 'model' => 'm']),
            new FakeTransport(),
            null,
            static fn (string $host): array => $host === 'llm.internal.example' ? ['203.0.113.9', '10.1.2.3'] : []
        );
        $caller = $factory->make();
        self::assertInstanceOf(RefusedCaller::class, $caller);
        self::assertSame('refused', $factory->name());
        self::assertStringContainsString('10.1.2.3', (string) $factory->notice());

        $result = $caller->stream(new ChatRequest([['role' => 'user', 'content' => 'hi']], 'm', 100, 0.2), static function (): void {
        }, static fn (): bool => false);
        self::assertSame('provider_down', $result->errorCode);
        self::assertFalse($result->started);
    }

    public function testAPrivateAddressStoredBeforeTheFixIsRefusedAtCallTime(): void
    {
        $transport = new FakeTransport();
        $factory = new CallerFactory(new Settings(['base_url' => 'https://169.254.169.254/v1', 'model' => 'm']), $transport, null, static fn (): array => []);
        self::assertInstanceOf(RefusedCaller::class, $factory->make());
    }

    public function testAPublicHostIsUsed(): void
    {
        $factory = new CallerFactory(
            new Settings(['base_url' => 'https://api.example.com/v1', 'model' => 'm']),
            new FakeTransport(),
            null,
            static fn (): array => ['203.0.113.9', '2606:4700::1111']
        );
        self::assertInstanceOf(StreamingCaller::class, $factory->make());
    }

    public function testTheStatusBoxSaysWhyCallsAreRefused(): void
    {
        $private = static fn (): array => ['10.1.2.3'];
        self::assertStringContainsString('10.1.2.3', SettingsPage::providerAddress(new Settings(['base_url' => 'https://llm.internal.example/v1']), $private));
        self::assertSame('ok', SettingsPage::providerAddress(new Settings(['base_url' => 'https://api.example.com/v1']), static fn (): array => ['203.0.113.9']));
        self::assertSame('not set', SettingsPage::providerAddress(new Settings(['base_url' => ''])));
    }

    public function testLocalhostIsNotResolved(): void
    {
        $factory = new CallerFactory(
            new Settings(['base_url' => 'http://localhost:11434/v1', 'model' => 'm']),
            new FakeTransport(),
            null,
            static function (): array {
                throw new \LogicException('localhost must not be resolved');
            }
        );
        self::assertInstanceOf(StreamingCaller::class, $factory->make());
    }
}
