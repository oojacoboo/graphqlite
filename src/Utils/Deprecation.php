<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Utils;

use function array_filter;
use function array_intersect_key;
use function array_key_exists;
use function array_map;
use function implode;
use function preg_replace;
use function sprintf;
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
        // The name of an anonymous class holds a NUL byte, where logs cut the text off, and the path of its file.
        $message = (string) preg_replace('/\0.*?:\d+\$[0-9a-f]+/s', '', $message);
        trigger_error($message, E_USER_DEPRECATED);
    }

    /**
     * The array that attributes took as their first argument before PHP had named arguments
     *
     * @param mixed[] $values The array
     * @param non-empty-list<string> $arguments The names of the arguments that replace the array
     * @param array<string, string> $aliases Key: another key of the array, value: the argument it stands for
     * @param list<int|string> $ignored Keys that are not read, in an array whose reader may expect them to be
     */
    public static function arrayArgument(
        string $attribute,
        array $values,
        array $arguments,
        array $aliases = [],
        array $ignored = [],
    ): void
    {
        if ($values === []) {
            return;
        }

        foreach (array_intersect_key($aliases, $values) as $argument) {
            $values[$argument] = true;
        }

        $given = array_filter($arguments, static fn (string $argument): bool => array_key_exists($argument, $values));
        self::once(sprintf(
            'Passing an array to #[%s] is deprecated and refused in GraphQLite 9. Use named arguments: %s.%s',
            $attribute,
            implode(', ', array_map(static fn (string $argument): string => $argument . ': ...', $given ?: $arguments)),
            $ignored === [] ? '' : ' It ignores the other keys of the array: ' . implode(', ', $ignored) . '.',
        ));
    }

    /** A class, method or argument that GraphQLite 9 no longer has */
    public static function removed(string $code, string|null $advice = null): void
    {
        self::once($code . ' is deprecated and removed in GraphQLite 9.' . ($advice === null ? '' : ' ' . $advice));
    }

    /** Lets every notice be raised again, for tests. */
    public static function forget(): void
    {
        self::$raised = [];
    }
}
