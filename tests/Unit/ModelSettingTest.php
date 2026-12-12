<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use IndianOpinion\SseChatWidget\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Issue 26: the model field takes a provider model id, not free text.
 */
final class ModelSettingTest extends TestCase
{
    protected function setUp(): void
    {
        \WpStub::reset();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function realModelIds(): array
    {
        return [
            'plain' => ['gpt-4o-mini'],
            'org and model' => ['meta-llama/llama-3.1-8b-instruct'],
            'tag' => ['llama3.1:8b'],
            'free tier tag' => ['meta-llama/llama-3.1-8b-instruct:free'],
            'scoped' => ['@cf/meta/llama-3-8b-instruct'],
            'path' => ['accounts/fireworks/models/llama-v3-70b-instruct'],
            'dotted vendor prefix' => ['us.vendor.model-v2:0'],
            'mixed case' => ['Qwen/Qwen2.5-72B-Instruct-Turbo'],
            'plus' => ['command-r-plus+tools'],
            'underscore' => ['my_deployment_1'],
            '128 characters' => [str_repeat('m', 128)],
        ];
    }

    #[DataProvider('realModelIds')]
    public function testRealModelIdsAreKept(string $model): void
    {
        [$values, $errors] = Settings::validate(['model' => '  ' . $model . ' '], ['model' => 'old-model']);
        self::assertArrayNotHasKey('model', $errors);
        self::assertSame($model, $values['model']);
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function badModels(): array
    {
        return [
            'script' => ['<script>alert("h15")</script>'],
            'quote' => ['gpt-4o" onfocus="x'],
            'space inside' => ['gpt 4o'],
            'newline' => ["gpt-4o\nX-Header: 1"],
            'control character' => ["gpt-4o\x07"],
            'leading dot' => ['.hidden'],
            'leading slash' => ['/etc/passwd'],
            '129 characters' => [str_repeat('m', 129)],
            'non-ASCII' => ['modèle'],
            'array' => [['gpt-4o']],
        ];
    }

    #[DataProvider('badModels')]
    public function testOtherInputIsRefusedAndTheOldValueKept(mixed $model): void
    {
        [$values, $errors] = Settings::validate(['model' => $model], ['model' => 'old-model']);
        self::assertArrayHasKey('model', $errors);
        self::assertSame('old-model', $values['model']);
    }

    public function testEmptyClearsTheModel(): void
    {
        [$values, $errors] = Settings::validate(['model' => '  '], ['model' => 'old-model']);
        self::assertArrayNotHasKey('model', $errors);
        self::assertSame('', $values['model']);
    }
}
