<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Http;

/**
 * Origin check for the public routes (case 12). Cached pages cannot carry a
 * nonce, so the Origin (or Referer) header takes its place.
 */
final class OriginCheck
{
    /** @var list<string> */
    private array $allowed;

    /**
     * @param list<string> $allowedOrigins Normalised origins, the site origin first.
     */
    public function __construct(array $allowedOrigins)
    {
        $this->allowed = [];
        foreach ($allowedOrigins as $o) {
            $n = self::normalise($o);
            if ($n !== null) {
                $this->allowed[] = $n;
            }
        }
    }

    /**
     * @param array<mixed> $extra
     */
    public static function forSite(string $homeUrl, array $extra): self
    {
        $list = [$homeUrl];
        foreach ($extra as $e) {
            if (is_string($e)) {
                $list[] = $e;
            }
        }
        return new self($list);
    }

    /**
     * True when the request may proceed.
     *
     * An Origin header must be a bare origin (scheme, host, optional port and
     * nothing else) equal to an allowed origin. Without an Origin header, the
     * Referer's origin (scheme, host and port) must be equal to one. A value
     * with userinfo, a backslash or any other odd spelling in its authority
     * is refused rather than guessed at.
     *
     * This is a filter against cross-site use from browsers, which always
     * send these headers truthfully. A non-browser client can send any
     * header it likes; the session token and the limits are what bound it.
     */
    public function passes(?string $origin, ?string $referer): bool
    {
        if ($origin !== null && $origin !== '') {
            $parts = self::parse($origin);
            return $parts !== null && $parts['rest'] === '' && $this->isAllowed($parts['origin']);
        }
        if ($referer !== null && $referer !== '') {
            $parts = self::parse($referer);
            return $parts !== null && $this->isAllowed($parts['origin']);
        }
        return false;
    }

    /**
     * scheme://host[:port], lower case, default ports dropped. Any path,
     * query or fragment is ignored, so a configured URL such as
     * https://example.org/blog/ gives its origin. Null when the value is not
     * an http or https URL with a plain authority (no userinfo).
     */
    public static function normalise(string $value): ?string
    {
        $parts = self::parse($value);
        return $parts === null ? null : $parts['origin'];
    }

    private function isAllowed(string $origin): bool
    {
        return in_array($origin, $this->allowed, true);
    }

    /**
     * Strict split of an absolute http or https URL. The authority must be a
     * host name, an IPv4 address or a bracketed IPv6 address, then an
     * optional port from 1 to 65535. Userinfo, percent-encoding, backslashes,
     * spaces and empty ports all fail here, so a value that another URL
     * parser might read with a different host is refused, not guessed at.
     *
     * @return array{origin: string, rest: string}|null
     */
    private static function parse(string $value): ?array
    {
        if (preg_match('~^(https?)://([^/?#]*)(.*)$~Dis', trim($value), $m) !== 1) {
            return null;
        }
        $scheme = strtolower($m[1]);
        $label = '[a-z0-9_](?:[a-z0-9_-]*[a-z0-9_])?';
        $authority = '~^(' . $label . '(?:\.' . $label . ')*|\[[0-9a-f:.]+\])(?::([0-9]{1,5}))?$~Di';
        if (preg_match($authority, $m[2], $a) !== 1) {
            return null;
        }
        $host = strtolower($a[1]);
        $port = isset($a[2]) ? (int) $a[2] : null;
        if ($port !== null && ($port < 1 || $port > 65535)) {
            return null;
        }
        if ($port === null || ($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80)) {
            return ['origin' => $scheme . '://' . $host, 'rest' => $m[3]];
        }
        return ['origin' => $scheme . '://' . $host . ':' . $port, 'rest' => $m[3]];
    }
}
