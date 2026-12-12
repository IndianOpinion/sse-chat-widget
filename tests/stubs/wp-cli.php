<?php

/**
 * A WP_CLI stand-in for the command tests: error() throws, like the real
 * one exits, and every line is recorded.
 */

declare(strict_types=1);

// phpcs:disable PSR1.Classes.ClassDeclaration.MissingNamespace
final class WpCliStubError extends RuntimeException
{
}

if (!class_exists('WP_CLI')) {
    final class WP_CLI
    {
        /** @var list<array{0: string, 1: string}> */
        public static array $out = [];

        public static function error(string $message): never
        {
            self::$out[] = ['error', $message];
            throw new WpCliStubError($message);
        }

        public static function success(string $message): void
        {
            self::$out[] = ['success', $message];
        }

        public static function warning(string $message): void
        {
            self::$out[] = ['warning', $message];
        }

        public static function line(string $message = ''): void
        {
            self::$out[] = ['line', $message];
        }

        public static function confirm(string $question): void
        {
            self::$out[] = ['confirm', $question];
        }
    }
}
// phpcs:enable
