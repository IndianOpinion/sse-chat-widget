<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use IndianOpinion\SseChatWidget\Cli\Command;
use PHPUnit\Framework\TestCase;

/**
 * WP-CLI warns on every command of a class when one of its options has the
 * name of a global argument, so no sse-chat option may use one.
 */
final class CliSynopsisTest extends TestCase
{
    private const WP_CLI_GLOBALS = [
        'path', 'url', 'ssh', 'http', 'user', 'skip-plugins', 'skip-themes',
        'skip-packages', 'require', 'exec', 'context', 'color', 'no-color',
        'debug', 'prompt', 'quiet',
    ];

    public function testNoOptionUsesTheNameOfAWpCliGlobal(): void
    {
        $seen = [];
        foreach ((new \ReflectionClass(Command::class))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            $doc = (string) $method->getDocComment();
            preg_match_all('/^\s*\*\s*\[--([a-z][a-z0-9-]*)/m', $doc, $m);
            foreach ($m[1] as $option) {
                $seen[] = $option;
                self::assertNotContains($option, self::WP_CLI_GLOBALS, sprintf('sse-chat %s declares --%s, a WP-CLI global.', $method->getName(), $option));
            }
        }
        self::assertContains('context-post', $seen);
    }

    public function testContextPostReadsAPostId(): void
    {
        self::assertSame(123, Command::contextPost(['context-post' => '123']));
        self::assertSame(0, Command::contextPost([]));
        self::assertSame(0, Command::contextPost(['context-post' => 'abc']));
        self::assertSame(0, Command::contextPost(['context-post' => true]));
    }
}
