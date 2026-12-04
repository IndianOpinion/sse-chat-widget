<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every file-based script a block.json names needs its .asset.php beside it.
 * WordPress before 6.5 refuses to register such a script without one (it
 * raises a notice and leaves the block with no script), and on every version
 * the asset file is where the script's dependencies come from.
 */
final class BlockAssetsTest extends TestCase
{
    private const SCRIPT_FIELDS = ['editorScript', 'script', 'viewScript'];

    /**
     * @return array<string, array{string, string}>
     */
    public static function fileScripts(): array
    {
        $out = [];
        $files = glob(dirname(__DIR__, 2) . '/blocks/*/block.json');
        foreach ($files === false ? [] : $files as $json) {
            $meta = json_decode((string) file_get_contents($json), true, 512, JSON_THROW_ON_ERROR);
            self::assertIsArray($meta);
            foreach (self::SCRIPT_FIELDS as $field) {
                foreach ((array) ($meta[$field] ?? []) as $value) {
                    if (is_string($value) && str_starts_with($value, 'file:')) {
                        $out[basename(dirname($json)) . ' ' . $field] = [dirname($json), substr($value, 5)];
                    }
                }
            }
        }
        return $out;
    }

    public function testTheWidgetBlockHasAFileScript(): void
    {
        self::assertArrayHasKey('widget editorScript', self::fileScripts());
    }

    #[DataProvider('fileScripts')]
    public function testScriptHasAnAssetFileWithItsDependencies(string $dir, string $script): void
    {
        $scriptPath = $dir . '/' . $script;
        self::assertFileExists($scriptPath);
        $assetPath = $dir . '/' . substr_replace($script, '.asset.php', -strlen('.js'));
        self::assertFileExists($assetPath, 'WordPress 6.4 does not register a block script without its asset file.');

        $asset = require $assetPath;
        self::assertIsArray($asset);
        self::assertIsList($asset['dependencies'] ?? null);
        self::assertContainsOnly('string', $asset['dependencies']);
        self::assertIsString($asset['version'] ?? null);

        preg_match_all('/\bwp\.([a-zA-Z]+)\b/', (string) file_get_contents($scriptPath), $m);
        foreach (array_unique($m[1]) as $global) {
            $handle = 'wp-' . strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $global));
            self::assertContains($handle, $asset['dependencies'], sprintf('%s uses wp.%s', $script, $global));
        }
    }
}
