<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use IndianOpinion\SseChatWidget\Cli\Command;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CliExportArgsTest extends TestCase
{
    public function testDefaultsToCsvWithAnOpenRange(): void
    {
        self::assertSame(['format' => 'csv', 'from' => '', 'to' => ''], Command::exportArgs([]));
    }

    public function testValidArgumentsPassThrough(): void
    {
        self::assertSame(
            ['format' => 'json', 'from' => '2026-11-01', 'to' => '2026-11-30'],
            Command::exportArgs(['format' => 'json', 'from' => '2026-11-01', 'to' => '2026-11-30'])
        );
        self::assertSame(
            ['format' => 'csv', 'from' => '2024-02-29', 'to' => '2024-02-29'],
            Command::exportArgs(['from' => '2024-02-29', 'to' => '2024-02-29'])
        );
    }

    /**
     * @return array<string, array{0: array<string, string|bool>, 1: string}>
     */
    public static function badArguments(): array
    {
        return [
            'word as from' => [['from' => 'bad', 'to' => 'bad'], '--from "bad"'],
            'month 13' => [['from' => '2026-13-45'], '--from "2026-13-45"'],
            'day 99 in to' => [['to' => '2026-99-99'], '--to "2026-99-99"'],
            'not a leap year' => [['from' => '2026-02-29'], '--from "2026-02-29"'],
            'time appended' => [['from' => '2026-11-01 00:00'], '--from "2026-11-01 00:00"'],
            'flag with no value' => [['from' => true], '--from ""'],
            'unknown format' => [['format' => 'bogus'], '--format "bogus"'],
            'upper-case format' => [['format' => 'CSV'], '--format "CSV"'],
            'range reversed' => [['from' => '2026-12-01', 'to' => '2026-11-01'], 'is after --to'],
        ];
    }

    /**
     * @param array<string, string|bool> $assoc
     */
    #[DataProvider('badArguments')]
    public function testBadArgumentsAreRefusedWithTheValueNamed(array $assoc, string $expected): void
    {
        try {
            Command::exportArgs($assoc);
            self::fail('Expected the arguments to be refused.');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString($expected, $e->getMessage());
        }
    }
}
