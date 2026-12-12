<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Model;

/**
 * Keeps the provider base URL off private, loopback, link-local and other
 * reserved addresses, so the settings screen cannot be used to make the
 * server send requests (with the API key) into its own network.
 *
 * The documented local-development names (localhost, 127.0.0.1, ::1) stay
 * allowed. Any other private address needs the
 * sse_chat_allow_private_provider filter to return true, for a provider
 * that is self-hosted on a private network.
 */
final class ProviderAddress
{
    public const LOCAL_NAMES = ['localhost', '127.0.0.1', '::1'];

    /** IPv4 ranges PHP's reserved and private flags do not cover. */
    private const EXTRA_V4 = [
        ['100.64.0.0', 10],  // Shared address space (carrier-grade NAT).
        ['192.0.0.0', 24],   // IETF protocol assignments.
        ['198.18.0.0', 15],  // Benchmarking.
        ['224.0.0.0', 4],    // Multicast.
    ];

    /** @var \Closure(string): list<string> */
    private \Closure $resolve;

    /**
     * @param (\Closure(string): list<string>)|null $resolve Host to IP addresses; defaults to DNS.
     */
    public function __construct(?\Closure $resolve = null)
    {
        $this->resolve = $resolve ?? \Closure::fromCallable([self::class, 'dns']);
    }

    public static function allowPrivate(): bool
    {
        return apply_filters('sse_chat_allow_private_provider', false) === true;
    }

    /**
     * Null when the URL may be used, else the reason it may not. With
     * $resolve false only an IP address written in the URL is checked, so
     * a settings save never waits on DNS.
     */
    public function refusal(string $url, bool $resolve): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return null;
        }
        $host = strtolower(trim($host, '[]'));
        if (in_array($host, self::LOCAL_NAMES, true) || self::allowPrivate()) {
            return null;
        }
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return self::isPublic($host) ? null : sprintf('The provider address %s is private, loopback, link-local or reserved.', $host);
        }
        if (!$resolve) {
            return null;
        }
        foreach (($this->resolve)($host) as $ip) {
            if (!self::isPublic($ip)) {
                return sprintf('The provider host %s resolves to %s, a private, loopback, link-local or reserved address.', $host, $ip);
            }
        }
        return null;
    }

    public static function isPublic(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }
        // IPv4-mapped (::ffff:a.b.c.d) and NAT64 (64:ff9b::a.b.c.d) carry an IPv4 address.
        $packed = inet_pton($ip);
        if (is_string($packed) && strlen($packed) === 16) {
            $prefix = substr($packed, 0, 12);
            if ($prefix === str_repeat("\0", 10) . "\xff\xff" || $prefix === "\x00\x64\xff\x9b" . str_repeat("\0", 8)) {
                $v4 = inet_ntop(substr($packed, 12));
                return is_string($v4) && self::isPublic($v4);
            }
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $long = (int) ip2long($ip);
            foreach (self::EXTRA_V4 as [$base, $bits]) {
                $mask = -1 << (32 - $bits);
                if (($long & $mask) === ((int) ip2long($base) & $mask)) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * A and AAAA records of a host. An unresolvable host gives no
     * addresses; the request then fails in the transport as before.
     *
     * @return list<string>
     */
    public static function dns(string $host): array
    {
        $ips = [];
        $v4 = gethostbynamel($host);
        if (is_array($v4)) {
            $ips = $v4;
        }
        if (function_exists('dns_get_record')) {
            set_error_handler(static fn (): bool => true);
            try {
                $records = dns_get_record($host, DNS_AAAA);
            } finally {
                restore_error_handler();
            }
            foreach (is_array($records) ? $records : [] as $r) {
                if (isset($r['ipv6']) && is_string($r['ipv6'])) {
                    $ips[] = $r['ipv6'];
                }
            }
        }
        return array_values(array_unique($ips));
    }
}
