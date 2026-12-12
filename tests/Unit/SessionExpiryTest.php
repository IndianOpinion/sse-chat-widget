<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use IndianOpinion\SseChatWidget\Session\SessionTokens;
use PHPUnit\Framework\TestCase;

/**
 * Issue 30: the expiry is signed into the token, so a later change to the
 * lifetime setting cannot extend a token already issued.
 */
final class SessionExpiryTest extends TestCase
{
    private const KEY = 'test session key';

    public function testRaisingTheLifetimeDoesNotExtendAnIssuedToken(): void
    {
        $issued = (new SessionTokens(self::KEY, 3600))->issue(1000);
        self::assertSame(1000 + 3600, $issued['expires']);

        $later = new SessionTokens(self::KEY, 168 * 3600);
        self::assertNull($later->verify($issued['token'], 1000 + 7200), 'two hours after a one-hour token');
        self::assertNotNull($later->verify($issued['token'], 1000 + 3599));

        $fresh = $later->issue(1000 + 7200);
        self::assertNotNull($later->verify($fresh['token'], 1000 + 7200 + 100 * 3600), 'new token gets the new lifetime');
    }

    public function testLoweringTheLifetimeAppliesAtOnce(): void
    {
        $issued = (new SessionTokens(self::KEY, 24 * 3600))->issue(1000);
        $later = new SessionTokens(self::KEY, 3600);
        self::assertNull($later->verify($issued['token'], 1000 + 7200));
        self::assertSame(['id' => $issued['id'], 'issued' => 1000, 'expires' => 1000 + 3600], $later->verify($issued['token'], 1000 + 60));
    }

    public function testTheSignedExpiryCannotBeEdited(): void
    {
        $tokens = new SessionTokens(self::KEY, 3600);
        $issued = $tokens->issue(1000);
        $edited = preg_replace('/^(v2\.[0-9a-f]{32}\.1000\.)4600\./', '${1}999999999.', $issued['token']);
        self::assertNotSame($issued['token'], $edited);
        self::assertNull((new SessionTokens(self::KEY, 168 * 3600))->verify($edited, 1000 + 7200));
    }

    public function testATokenFromVersionOneIsAcceptedForOneLifetime(): void
    {
        $id = str_repeat('ab', 16);
        $payload = 'v1.' . $id . '.1000';
        $v1 = $payload . '.' . hash_hmac('sha256', $payload, self::KEY);
        $tokens = new SessionTokens(self::KEY, 3600);
        self::assertSame(['id' => $id, 'issued' => 1000, 'expires' => 4600], $tokens->verify($v1, 2000));
        self::assertNull($tokens->verify($v1, 4600));
        self::assertNull((new SessionTokens('another key', 3600))->verify($v1, 2000));
    }

    public function testFormat(): void
    {
        $issued = (new SessionTokens(self::KEY, 3600))->issue(1000);
        self::assertMatchesRegularExpression('/^v2\.[0-9a-f]{32}\.1000\.4600\.[0-9a-f]{64}$/', $issued['token']);
        self::assertLessThan(200, strlen($issued['token']));
    }
}
