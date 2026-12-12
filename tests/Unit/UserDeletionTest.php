<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use IndianOpinion\SseChatWidget\Log\Schema;
use IndianOpinion\SseChatWidget\Privacy;
use IndianOpinion\SseChatWidget\Tests\Fakes\UserRowsWpdb;
use PHPUnit\Framework\TestCase;

/**
 * Issue 29: deleting a user deletes their conversations and messages, the
 * same end state the personal data eraser produces.
 */
final class UserDeletionTest extends TestCase
{
    private UserRowsWpdb $db;

    protected function setUp(): void
    {
        \WpStub::reset();
        $this->db = new UserRowsWpdb();
        $GLOBALS['wpdb'] = $this->db;
        // The hooks Plugin::boot() adds.
        add_action('delete_user', [Privacy::class, 'onDeleteUser']);
        add_action('wpmu_delete_user', [Privacy::class, 'onDeleteNetworkUser']);
        update_option(Schema::VERSION_OPTION, Schema::VERSION);
        \WpStub::$userId = 1;
    }

    protected function tearDown(): void
    {
        $GLOBALS['wpdb'] = new \wpdb(null);
    }

    public function testDeletingAUserDeletesTheirConversationsAndMessages(): void
    {
        $this->db->conversations = ['wp_' => ['6' => ['c-six']]];

        do_action('delete_user', 6, null, null);

        self::assertContains("DELETE FROM wp_sse_chat_messages WHERE conversation_id IN ('c-six')", $this->db->log);
        self::assertContains("DELETE FROM wp_sse_chat_conversations WHERE id IN ('c-six')", $this->db->log);
        self::assertSame([['wp_sse_chat_audit', 'user_deleted', 'user=6', 1]], $this->db->audits);
    }

    public function testAUserWithNoConversationsWritesNothing(): void
    {
        do_action('delete_user', 7, null, null);

        self::assertSame([], $this->deletes());
        self::assertSame([], $this->db->audits);
    }

    public function testTheFilterKeepsTheLog(): void
    {
        $this->db->conversations = ['wp_' => ['6' => ['c-six']]];
        add_filter('sse_chat_erase_on_user_delete', static fn (): bool => false);

        do_action('delete_user', 6, null, null);

        self::assertSame([], $this->deletes());
    }

    public function testNoTablesOnTheSiteMeansNoQuery(): void
    {
        delete_option(Schema::VERSION_OPTION);
        do_action('delete_user', 6, null, null);
        self::assertSame([], $this->db->log);
    }

    public function testRemovingAUserFromOneSiteOfANetworkKeepsTheirLog(): void
    {
        \WpStub::$multisite = true;
        $this->db->conversations = ['wp_' => ['6' => ['c-six']]];

        do_action('delete_user', 6, null, null);

        self::assertSame([], $this->deletes());
    }

    public function testDeletingAUserFromTheNetworkCleansEverySite(): void
    {
        \WpStub::$multisite = true;
        \WpStub::$sites = [1, 2, 3];
        switch_to_blog(2);
        update_option(Schema::VERSION_OPTION, Schema::VERSION);
        restore_current_blog();
        // Site 3 never had the plugin's tables.
        $this->db->conversations = ['wp_' => ['6' => ['c-one']], 'wp_2_' => ['6' => ['c-two']]];

        do_action('wpmu_delete_user', 6, null);

        self::assertContains("DELETE FROM wp_sse_chat_conversations WHERE id IN ('c-one')", $this->db->log);
        self::assertContains("DELETE FROM wp_2_sse_chat_conversations WHERE id IN ('c-two')", $this->db->log);
        self::assertSame([], array_values(array_filter($this->db->log, static fn (string $q): bool => str_contains($q, 'wp_3_'))));
        self::assertSame(1, \WpStub::$blogId);
    }

    public function testADatabaseFailureDoesNotStopTheUserDeletion(): void
    {
        $this->db->conversations = ['wp_' => ['6' => ['c-six']]];
        $this->db->failDeletes = true;

        do_action('delete_user', 6, null, null);

        self::assertNotSame([], $this->deletes());
    }

    /**
     * @return list<string>
     */
    private function deletes(): array
    {
        return array_values(array_filter($this->db->log, static fn (string $q): bool => str_starts_with($q, 'DELETE')));
    }
}
