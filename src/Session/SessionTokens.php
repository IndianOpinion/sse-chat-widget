<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Session;

/**
 * Stateless session tokens (case 3): a random session id, the issue time,
 * the expiry and an HMAC over all three. Not bound to the IP.
 *
 * Format: v2.<32 hex id>.<issued unix time>.<expires unix time>.<64 hex hmac>
 *
 * The expiry is signed into the token, so raising the lifetime setting
 * never extends a token already issued. Lowering it applies at once: a
 * token is valid until the earlier of its signed expiry and its issue time
 * plus the current lifetime.
 *
 * Tokens issued by 0.1.0 (v1.<id>.<issued>.<hmac>, no expiry) are still
 * accepted until their issue time plus the current lifetime, so open
 * conversations survive the upgrade. They are at most one lifetime old.
 */
final class SessionTokens
{
    public function __construct(
        private readonly string $key,
        private readonly int $lifetimeSeconds,
    ) {
    }

    /**
     * @return array{token: string, id: string, issued: int, expires: int}
     */
    public function issue(int $now): array
    {
        $id = bin2hex(random_bytes(16));
        $expires = $now + $this->lifetimeSeconds;
        return [
            'token' => $this->sign('v2.' . $id . '.' . $now . '.' . $expires),
            'id' => $id,
            'issued' => $now,
            'expires' => $expires,
        ];
    }

    /**
     * @return array{id: string, issued: int, expires: int}|null Null when missing, malformed, forged or expired.
     */
    public function verify(mixed $token, int $now): ?array
    {
        if (!is_string($token) || strlen($token) > 200) {
            return null;
        }
        if (preg_match('/^(v2\.([0-9a-f]{32})\.(\d{1,12})\.(\d{1,12}))\.[0-9a-f]{64}$/', $token, $m) === 1) {
            $payload = $m[1];
            $id = $m[2];
            $issued = (int) $m[3];
            $expires = min((int) $m[4], $issued + $this->lifetimeSeconds);
        } elseif (preg_match('/^(v1\.([0-9a-f]{32})\.(\d{1,12}))\.[0-9a-f]{64}$/', $token, $m) === 1) {
            $payload = $m[1];
            $id = $m[2];
            $issued = (int) $m[3];
            $expires = $issued + $this->lifetimeSeconds;
        } else {
            return null;
        }
        if (!hash_equals($this->sign($payload), $token)) {
            return null;
        }
        if ($issued > $now + 60 || $now >= $expires) {
            return null;
        }
        return ['id' => $id, 'issued' => $issued, 'expires' => $expires];
    }

    private function sign(string $payload): string
    {
        return $payload . '.' . hash_hmac('sha256', $payload, $this->key);
    }
}
