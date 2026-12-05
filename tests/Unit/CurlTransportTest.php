<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use IndianOpinion\SseChatWidget\Model\Transport\CurlTransport;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

/**
 * Runs the real curl handle against the PHP built-in server, so the option
 * array is built on whatever PHP runs the suite (8.1 has no
 * CURLOPT_XFERINFOFUNCTION).
 */
#[RequiresPhpExtension('curl')]
final class CurlTransportTest extends TestCase
{
    /** @var resource|null */
    private $server = null;
    private int $port = 0;

    protected function tearDown(): void
    {
        if (is_resource($this->server)) {
            proc_terminate($this->server);
            proc_close($this->server);
        }
        $this->server = null;
    }

    private function startServer(): void
    {
        $probe = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        self::assertNotFalse($probe, $errstr);
        $name = (string) stream_socket_get_name($probe, false);
        fclose($probe);
        $this->port = (int) substr($name, (int) strrpos($name, ':') + 1);

        $router = dirname(__DIR__) . '/fixtures/slow-stream-server.php';
        $null = ['file', '/dev/null', 'w'];
        $process = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . $this->port, $router],
            [0 => ['file', '/dev/null', 'r'], 1 => $null, 2 => $null],
            $pipes
        );
        self::assertIsResource($process);
        $this->server = $process;

        $deadline = microtime(true) + 5.0;
        while (microtime(true) < $deadline) {
            $socket = @fsockopen('127.0.0.1', $this->port, $errno, $errstr, 0.2);
            if ($socket !== false) {
                fclose($socket);
                return;
            }
            usleep(50000);
        }
        self::fail('built-in server did not start');
    }

    public function testIdleCallbackStopsAStreamingResponse(): void
    {
        $this->startServer();
        $chunks = [];
        $started = microtime(true);
        $result = (new CurlTransport())->post(
            'http://127.0.0.1:' . $this->port . '/',
            ['Content-Type' => 'application/json'],
            '{}',
            static function (string $data) use (&$chunks): bool {
                $chunks[] = $data;
                return true;
            },
            static function () use (&$chunks): bool {
                return count($chunks) >= 2;
            },
            30
        );

        self::assertSame(200, $result->status);
        self::assertTrue($result->aborted);
        self::assertTrue($result->firstByte);
        self::assertNull($result->error);
        self::assertGreaterThanOrEqual(2, count($chunks));
        self::assertLessThan(8.0, microtime(true) - $started, 'the stream was not cut short');
    }

    public function testConnectionFailureIsReportedNotThrown(): void
    {
        $probe = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        self::assertNotFalse($probe, $errstr);
        $name = (string) stream_socket_get_name($probe, false);
        fclose($probe);

        $result = (new CurlTransport())->post(
            'http://' . $name . '/',
            [],
            '{}',
            static fn (string $data): bool => true,
            static fn (): bool => false,
            5
        );

        self::assertNull($result->status);
        self::assertNotNull($result->error);
        self::assertFalse($result->aborted);
    }
}
