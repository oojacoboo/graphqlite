<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Utils;

use function trigger_error;

use const E_USER_DEPRECATED;

/**
 * Raises the notices about what GraphQLite 9 changes, each text once per process.
 *
 * @internal
 */
final class Deprecation
{
    /** @var array<string, true> */
    private static array $raised = [];

    public static function once(string $message): void
    {
        if (isset(self::$raised[$message])) {
            return;
        }

        self::$raised[$message] = true;
        trigger_error($message, E_USER_DEPRECATED);
    }

    /** Lets every notice be raised again, for tests. */
    public static function forget(): void
    {
        self::$raised = [];
    }
}
