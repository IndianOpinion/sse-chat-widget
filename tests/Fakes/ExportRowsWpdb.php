<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Fakes;

// phpcs:disable PSR1.Methods.CamelCapsMethodName
/**
 * Returns the given rows to the log export query, once.
 */
final class ExportRowsWpdb extends \wpdb
{
    /**
     * @param list<array<string, mixed>> $rows
     */
    public function __construct(private array $rows)
    {
        parent::__construct(null);
    }

    public function get_results(?string $query = null, string $output = OBJECT): array
    {
        $rows = $this->rows;
        $this->rows = [];
        return $rows;
    }
}
// phpcs:enable
