<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Utils;

use function preg_replace;
use function trigger_error;

use const E_USER_DEPRECATED;

/**
 * Raises a deprecation notice once per process.
 *
 * @internal
 */
final class Deprecation
{
    /** @var array<string, true> */
    private static array $raised = [];

    /** @param string $subject What is deprecated; its first notice is the only one, whatever the text */
    public static function once(string $message, string $subject): void
    {
        if (isset(self::$raised[$subject])) {
            return;
        }

        self::$raised[$subject] = true;
        // The name of an anonymous class holds a NUL byte, where logs cut the text off, and the path of its file.
        $message = (string) preg_replace('/\0.*?:\d+\$[0-9a-f]+/s', '', $message);
        trigger_error($message, E_USER_DEPRECATED);
    }

    /** Lets every notice be raised again, for tests. */
    public static function forget(): void
    {
        self::$raised = [];
    }
}
