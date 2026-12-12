<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Fakes;

// phpcs:disable PSR1.Methods.CamelCapsMethodName
/**
 * Answers the two reads the deletion makes and records the writes.
 */
final class UserRowsWpdb extends \wpdb
{
    /** @var array<string, array<string, list<string>>> prefix => user id => conversation ids */
    public array $conversations = [];
    /** @var list<array{0: string, 1: string, 2: string, 3: int}> */
    public array $audits = [];
    public bool $failDeletes = false;

    public function __construct()
    {
        parent::__construct(null);
    }

    public function get_var(?string $query = null, int $x = 0, int $y = 0): ?string
    {
        $this->log[] = (string) $query;
        return (string) count($this->idsFor((string) $query));
    }

    /** @return list<string> */
    public function get_col(?string $query = null, int $x = 0): array
    {
        $this->log[] = (string) $query;
        return $this->idsFor((string) $query);
    }

    public function query(string $query): int|bool
    {
        $this->log[] = $query;
        if ($this->failDeletes && str_starts_with($query, 'DELETE')) {
            return false;
        }
        return 1;
    }

    /** @param array<string, mixed> $data */
    public function insert(string $table, array $data): int|false
    {
        $this->audits[] = [$table, (string) $data['route'], (string) $data['detail'], (int) $data['count']];
        return 1;
    }

    /** @return list<string> */
    private function idsFor(string $query): array
    {
        if (preg_match('/FROM (\w+?)sse_chat_conversations WHERE user_id = (\d+)/', $query, $m) !== 1) {
            return [];
        }
        return $this->conversations[$m[1]][$m[2]] ?? [];
    }
}
// phpcs:enable
