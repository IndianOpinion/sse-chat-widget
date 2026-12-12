<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use IndianOpinion\SseChatWidget\Plugin;
use PHPUnit\Framework\TestCase;

/**
 * Issue 34: deleting a site of a network drops this plugin's tables for
 * that site, through core's wpmu_drop_tables filter.
 */
final class SiteDeletionTest extends TestCase
{
    protected function setUp(): void
    {
        \WpStub::reset();
        $GLOBALS['wpdb'] = new \wpdb(null);
    }

    public function testTheDeletedSitesTablesAreAddedToCoresList(): void
    {
        $core = ['wp_3_posts', 'wp_3_options'];

        $tables = Plugin::dropTables($core, 3);

        self::assertSame([
            'wp_3_posts',
            'wp_3_options',
            'wp_3_sse_chat_conversations',
            'wp_3_sse_chat_messages',
            'wp_3_sse_chat_audit',
            'wp_3_sse_chat_counters',
        ], $tables);
    }

    public function testNoOtherSitesTablesAreAdded(): void
    {
        $tables = Plugin::dropTables([], 3);
        foreach ($tables as $table) {
            self::assertStringStartsWith('wp_3_', $table);
        }
        self::assertNotContains('wp_sse_chat_messages', $tables);
        self::assertNotContains('wp_2_sse_chat_messages', $tables);
    }

    public function testThePrefixComesFromTheDeletedSiteNotTheCurrentOne(): void
    {
        // The deletion runs from network admin, but may run while another site is current.
        $GLOBALS['wpdb']->prefix = 'wp_2_';
        self::assertContains('wp_5_sse_chat_counters', Plugin::dropTables([], 5));
    }

    public function testOddInputIsPassedThrough(): void
    {
        self::assertSame('not an array', Plugin::dropTables('not an array', 3));
        self::assertSame(['wp_posts'], Plugin::dropTables(['wp_posts'], 0));
    }
}
