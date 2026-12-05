<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use IndianOpinion\SseChatWidget\Model\Transport\CurlTransport;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

/**
 * The curl transport only speaks http and https, on every PHP version.
 * PHP 8.1 and 8.2 have no CURLOPT_PROTOCOLS_STR, so they take the older
 * bit mask; the second test checks that mask on the curl in use here.
 */
#[RequiresPhpExtension('curl')]
final class CurlTransportProtocolsTest extends TestCase
{
    private string $file = '';

    protected function setUp(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'sse-chat-widget-');
        self::assertIsString($file);
        file_put_contents($file, 'local file contents');
        $this->file = $file;
    }

    protected function tearDown(): void
    {
        if ($this->file !== '' && is_file($this->file)) {
            unlink($this->file);
        }
    }

    public function testTransportRefusesAFileUrl(): void
    {
        $chunks = [];
        $result = (new CurlTransport())->post(
            'file://' . $this->file,
            [],
            '{}',
            static function (string $data) use (&$chunks): bool {
                $chunks[] = $data;
                return true;
            },
            static fn (): bool => false,
            5
        );

        self::assertNotNull($result->error);
        self::assertFalse($result->firstByte);
        self::assertStringNotContainsString('local file contents', $result->body);
        self::assertSame([], $chunks);
    }

    public function testProtocolMaskRefusesAFileUrl(): void
    {
        $mask = (new \ReflectionMethod(CurlTransport::class, 'protocolMask'))->invoke(null);
        self::assertSame([CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP], $mask);

        // Without a limit this curl reads the file, so the check below means
        // something.
        self::assertSame('local file contents', $this->fetch([]));
        self::assertFalse($this->fetch($mask));
    }

    /**
     * @param array<int, mixed> $options
     */
    private function fetch(array $options): string|false
    {
        $handle = curl_init('file://' . $this->file);
        self::assertNotFalse($handle);
        curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true] + $options);
        $body = curl_exec($handle);
        curl_close($handle);
        return is_string($body) ? $body : false;
    }
}
