<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Utils;

use function array_filter;
use function array_flip;
use function array_intersect_key;
use function array_key_exists;
use function array_map;
use function implode;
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
        trigger_error($message, E_USER_DEPRECATED);
    }

    /**
     * The array that attributes took as their first argument before PHP had named arguments
     *
     * @param mixed[] $values The array
     * @param non-empty-list<string> $arguments The names of the arguments that replace the array
     * @param array<string, string> $aliases Key: another key of the array, value: the argument it stands for
     * @param list<string> $refused Keys that GraphQLite 9 has no argument for, and that raise a notice of their own
     */
    public static function arrayArgument(
        string $attribute,
        array $values,
        array $arguments,
        array $aliases = [],
        array $refused = [],
    ): void
    {
        if ($values === []) {
            return;
        }

        foreach (array_intersect_key($aliases, $values) as $argument) {
            $values[$argument] = true;
        }

        $given = array_filter($arguments, static fn (string $argument): bool => array_key_exists($argument, $values));
        if ($given === [] && array_filter(array_intersect_key($values, array_flip($refused)), static fn (mixed $value): bool => $value !== null) !== []) {
            return;
        }

        self::once(sprintf(
            'Passing an array to #[%s] is deprecated and refused in GraphQLite 9. Use named arguments: %s.',
            $attribute,
            implode(', ', array_map(static fn (string $argument): string => $argument . ': ...', $given ?: $arguments)),
        ));
    }

    /** The "for" argument of a parameter attribute */
    public static function forArgument(string $attribute, string $for): void
    {
        self::once(sprintf(
            '#[%s(for: "%s")] is deprecated and refused in GraphQLite 9. Put the attribute on the parameter, or list it '
            . 'under that name in the parameterAttributes of #[SourceField].',
            $attribute,
            $for,
        ));
    }

    /** Lets every notice be raised again, for tests. */
    public static function forget(): void
    {
        self::$raised = [];
    }
}
