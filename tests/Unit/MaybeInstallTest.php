<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use IndianOpinion\SseChatWidget\Log\Schema;
use IndianOpinion\SseChatWidget\Plugin;
use PHPUnit\Framework\TestCase;

/**
 * Issue 28: the admin_init install runs only for a user who can manage
 * the plugin, not for anonymous admin-ajax requests or subscribers.
 */
final class MaybeInstallTest extends TestCase
{
    private \wpdb $db;

    protected function setUp(): void
    {
        \WpStub::reset();
        $this->db = new \wpdb(null);
        $GLOBALS['wpdb'] = $this->db;
    }

    protected function tearDown(): void
    {
        $GLOBALS['wpdb'] = new \wpdb(null);
    }

    public function testAnonymousRequestDoesNotInstall(): void
    {
        Plugin::maybeInstall();
        self::assertFalse(get_option(Schema::VERSION_OPTION));
        self::assertSame([], $this->db->log);
    }

    public function testSubscriberDoesNotInstall(): void
    {
        \WpStub::$userId = 7;
        \WpStub::$caps['read'] = true;
        Plugin::maybeInstall();
        self::assertFalse(get_option(Schema::VERSION_OPTION));
        self::assertSame([], $this->db->log);
    }

    public function testAdministratorInstalls(): void
    {
        \WpStub::$userId = 1;
        \WpStub::$caps['manage_options'] = true;
        Plugin::maybeInstall();
        self::assertSame(Schema::VERSION, get_option(Schema::VERSION_OPTION));
        self::assertNotEmpty($this->db->log);
    }

    public function testFilteredCapabilityInstalls(): void
    {
        add_filter('sse_chat_capability', static fn (): string => 'edit_others_posts');
        \WpStub::$userId = 4;
        \WpStub::$caps['edit_others_posts'] = true;
        Plugin::maybeInstall();
        self::assertSame(Schema::VERSION, get_option(Schema::VERSION_OPTION));
    }

    public function testCurrentSchemaIsLeftAlone(): void
    {
        update_option(Schema::VERSION_OPTION, Schema::VERSION);
        \WpStub::$userId = 1;
        \WpStub::$caps['manage_options'] = true;
        Plugin::maybeInstall();
        self::assertSame([], $this->db->log);
    }
}
