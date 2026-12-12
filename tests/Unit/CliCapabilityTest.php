<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use IndianOpinion\SseChatWidget\Cli\Command;
use IndianOpinion\SseChatWidget\Settings;
use PHPUnit\Framework\TestCase;

/**
 * Issue 27: with --user, the CLI applies the admin screens' capability.
 * Without --user (user 0) it is the shell and is trusted.
 */
final class CliCapabilityTest extends TestCase
{
    protected function setUp(): void
    {
        \WpStub::reset();
        \WP_CLI::$out = [];
        update_option(Settings::OPTION, ['kill' => false]);
    }

    public function testSubscriberCannotTurnTheKillSwitchOn(): void
    {
        \WpStub::$userId = 5;
        try {
            (new Command())->kill(['on'], []);
            self::fail('Expected a capability error.');
        } catch (\WpCliStubError $e) {
            self::assertStringContainsString('manage_options', $e->getMessage());
        }
        self::assertFalse(get_option(Settings::OPTION)['kill']);
        self::assertSame([], did_action_with('sse_chat_kill_switch_changed'));
    }

    public function testSubscriberCannotTurnTheKillSwitchOff(): void
    {
        update_option(Settings::OPTION, ['kill' => true]);
        \WpStub::$userId = 5;
        $this->expectException(\WpCliStubError::class);
        try {
            (new Command())->kill(['off'], []);
        } finally {
            self::assertTrue(get_option(Settings::OPTION)['kill']);
        }
    }

    public function testShellWithoutUserIsTrusted(): void
    {
        (new Command())->kill(['on'], []);
        self::assertTrue(get_option(Settings::OPTION)['kill']);
        self::assertContains(['success', 'Kill switch on.'], \WP_CLI::$out);
    }

    public function testUserWithTheCapabilityMayAct(): void
    {
        \WpStub::$userId = 1;
        \WpStub::$caps['manage_options'] = true;
        (new Command())->kill(['on'], []);
        self::assertTrue(get_option(Settings::OPTION)['kill']);
    }

    public function testTheCapabilityFilterIsHonoured(): void
    {
        add_filter('sse_chat_capability', static fn (string $cap, string $context): string => $context === 'settings' ? 'edit_others_posts' : $cap, 10, 2);
        \WpStub::$userId = 3;
        \WpStub::$caps['edit_others_posts'] = true;
        self::assertNull(Command::capabilityError('settings'));
        self::assertNotNull(Command::capabilityError('log_delete'));
    }

    public function testLogCommandsAndAskRefuseAUserWithoutTheCapability(): void
    {
        \WpStub::$userId = 5;
        $calls = [
            'ask' => static fn () => (new Command())->ask(['When?'], []),
            'logs export' => static fn () => (new Command())->logs(['export'], []),
            'logs purge' => static fn () => (new Command())->logs(['purge'], ['yes' => true]),
        ];
        foreach ($calls as $name => $call) {
            try {
                $call();
                self::fail($name . ' ran for a user without the capability.');
            } catch (\WpCliStubError $e) {
                self::assertStringContainsString('capability', $e->getMessage(), $name);
            }
        }
    }
}
