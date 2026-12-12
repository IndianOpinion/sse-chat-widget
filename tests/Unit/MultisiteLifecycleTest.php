<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use IndianOpinion\SseChatWidget\Log\Schema;
use IndianOpinion\SseChatWidget\Plugin;
use IndianOpinion\SseChatWidget\Settings;
use IndianOpinion\SseChatWidget\Uninstaller;
use PHPUnit\Framework\TestCase;

/**
 * Activation, deactivation, new sites and uninstall on a two-site network
 * (issues 23 and 25). The stub keeps options and cron per site and moves
 * the table prefix on switch_to_blog, as WordPress does.
 */
final class MultisiteLifecycleTest extends TestCase
{
    private \wpdb $db;

    protected function setUp(): void
    {
        \WpStub::reset();
        $this->db = new \wpdb(null);
        $GLOBALS['wpdb'] = $this->db;
        \WpStub::$multisite = true;
        \WpStub::$sites = [1, 2];
    }

    protected function tearDown(): void
    {
        $GLOBALS['wpdb'] = new \wpdb(null);
    }

    public function testNetworkActivationCreatesTablesAndCronOnEverySite(): void
    {
        Plugin::activate(true);

        foreach (['wp_', 'wp_2_'] as $prefix) {
            self::assertNotEmpty($this->queriesMatching('/CREATE TABLE IF NOT EXISTS ' . $prefix . 'sse_chat_counters\b/'), $prefix);
        }
        self::assertSame(Schema::VERSION, \WpStub::$options[Schema::VERSION_OPTION] ?? null);
        self::assertSame(Schema::VERSION, \WpStub::$options['2:' . Schema::VERSION_OPTION] ?? null);
        self::assertArrayHasKey(Plugin::CRON_HOOK, \WpStub::$scheduled);
        self::assertArrayHasKey('2:' . Plugin::CRON_HOOK, \WpStub::$scheduled);
        self::assertSame(1, \WpStub::$blogId);
        self::assertSame('wp_', $this->db->prefix);
    }

    public function testSingleSiteActivationTouchesOnlyTheCurrentSite(): void
    {
        Plugin::activate(false);

        self::assertNotEmpty($this->queriesMatching('/CREATE TABLE IF NOT EXISTS wp_sse_chat_counters\b/'));
        self::assertSame([], $this->queriesMatching('/wp_2_sse_chat/'));
        self::assertArrayNotHasKey('2:' . Schema::VERSION_OPTION, \WpStub::$options);
    }

    public function testNetworkDeactivationClearsCronOnEverySite(): void
    {
        foreach ([1, 2] as $id) {
            switch_to_blog($id);
            wp_schedule_event(time(), 'hourly', Plugin::CRON_HOOK);
            restore_current_blog();
        }

        Plugin::deactivate(true);

        self::assertArrayNotHasKey(Plugin::CRON_HOOK, \WpStub::$scheduled);
        self::assertArrayNotHasKey('2:' . Plugin::CRON_HOOK, \WpStub::$scheduled);
    }

    public function testNewSiteGetsTablesOnlyWhenThePluginIsNetworkActive(): void
    {
        $site = (object) ['blog_id' => '3'];

        Plugin::initializeSite($site);
        self::assertSame([], $this->queriesMatching('/wp_3_sse_chat/'));

        \WpStub::$siteOptions['active_sitewide_plugins'] = [plugin_basename(Plugin::file()) => time()];
        Plugin::initializeSite($site);
        self::assertNotEmpty($this->queriesMatching('/CREATE TABLE IF NOT EXISTS wp_3_sse_chat_counters\b/'));
        self::assertArrayHasKey('3:' . Plugin::CRON_HOOK, \WpStub::$scheduled);
        self::assertSame(1, \WpStub::$blogId);
    }

    public function testUninstallCleansEverySite(): void
    {
        Plugin::activate(true);
        foreach ([1, 2] as $id) {
            switch_to_blog($id);
            update_option(Settings::OPTION, ['enabled' => true]);
            restore_current_blog();
        }

        $results = Uninstaller::runAll();

        self::assertSame([1, 2], array_keys($results));
        foreach (['', '2:'] as $key) {
            foreach ([Settings::OPTION, Schema::VERSION_OPTION, Schema::STATUS_OPTION] as $option) {
                self::assertArrayNotHasKey($key . $option, \WpStub::$options, $key . $option);
            }
            self::assertArrayNotHasKey($key . Plugin::CRON_HOOK, \WpStub::$scheduled);
        }
        self::assertNotEmpty($this->queriesMatching('/DROP TABLE IF EXISTS wp_sse_chat_counters\b/'));
        self::assertNotEmpty($this->queriesMatching('/DROP TABLE IF EXISTS wp_2_sse_chat_counters\b/'));
        self::assertNotEmpty($this->queriesMatching('/DELETE FROM wp_2_options WHERE/'));
        // The log stays by default, on both sites.
        self::assertSame([], $this->queriesMatching('/DROP TABLE IF EXISTS wp_(2_)?sse_chat_messages/'));
    }

    public function testUninstallHonoursEachSitesOwnDeleteLogSetting(): void
    {
        switch_to_blog(2);
        update_option(Settings::OPTION, ['delete_log_on_uninstall' => true]);
        restore_current_blog();

        $results = Uninstaller::runAll();

        self::assertFalse($results[1]['log_deleted']);
        self::assertTrue($results[2]['log_deleted']);
        self::assertNotEmpty($this->queriesMatching('/DROP TABLE IF EXISTS wp_2_sse_chat_messages/'));
        self::assertSame([], $this->queriesMatching('/DROP TABLE IF EXISTS wp_sse_chat_messages/'));
    }

    public function testSingleSiteUninstallRunsOnce(): void
    {
        \WpStub::$multisite = false;
        self::assertSame([1], array_keys(Uninstaller::runAll()));
        self::assertSame([], $this->queriesMatching('/wp_2_/'));
    }

    /**
     * @return list<string>
     */
    private function queriesMatching(string $pattern): array
    {
        return array_values(array_filter($this->db->log, static fn (string $q): bool => preg_match($pattern, $q) === 1));
    }
}
