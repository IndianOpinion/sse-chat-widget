<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use IndianOpinion\SseChatWidget\Admin\LogPage;
use IndianOpinion\SseChatWidget\Log\WpdbLogStore;
use IndianOpinion\SseChatWidget\Tests\Fakes\ExportRowsWpdb;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Issue 31: formula cells are neutralised in the CSV export even behind
 * leading spaces, which spreadsheets skip before parsing.
 */
final class CsvFormulaTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function cells(): array
    {
        return [
            'equals' => ['=2+5', "'=2+5"],
            'plus' => ['+2+5', "'+2+5"],
            'minus' => ['-2+5', "'-2+5"],
            'at' => ['@SUM(A1)', "'@SUM(A1)"],
            'tab' => ["\t@2+5", "'\t@2+5"],
            'carriage return' => ["\r=2+5", "'\r=2+5"],
            'space then equals' => [' =2+5', "' =2+5"],
            'spaces then at' => ['   @2+5', "'   @2+5"],
            'space then tab' => [" \t=2+5", "' \t=2+5"],
            'newline then equals' => ["\n=2+5", "'\n=2+5"],
            'plain text' => ['The dam opened in 2019.', 'The dam opened in 2019.'],
            'equals later' => ['a = b', 'a = b'],
            'spaces then text' => ['  hello', '  hello'],
            'empty' => ['', ''],
            'only spaces' => ['   ', '   '],
        ];
    }

    #[DataProvider('cells')]
    public function testCell(string $in, string $out): void
    {
        self::assertSame($out, LogPage::csvCell($in));
    }

    public function testExportNeutralisesEveryColumn(): void
    {
        $store = new WpdbLogStore(new ExportRowsWpdb([
            ['id' => 2, 'conversation_id' => 'c1', 'role' => 'assistant', 'text' => ' =2+5+H34SPACECHAT', 'model' => ' =m', 'notes' => '  @note'],
        ]));
        $out = fopen('php://memory', 'w+b');
        self::assertIsResource($out);
        self::assertSame(1, LogPage::writeCsv($out, $store, '', ''));
        rewind($out);
        $lines = explode("\n", trim((string) stream_get_contents($out)));
        $row = str_getcsv($lines[1], ',', '"', '\\');
        $cells = array_combine(LogPage::CSV_COLUMNS, $row);
        self::assertSame("' =2+5+H34SPACECHAT", $cells['text']);
        self::assertSame("' =m", $cells['model']);
        self::assertSame("'  @note", $cells['notes']);
    }
}
