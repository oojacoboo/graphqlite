<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Utils;

use Throwable;

use function array_filter;
use function array_flip;
use function array_intersect_key;
use function array_key_exists;
use function array_map;
use function class_exists;
use function implode;
use function interface_exists;
use function preg_replace;
use function sprintf;
use function str_starts_with;
use function strrpos;
use function substr;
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

    /** @var array<string, true> The attribute classes that were looked up */
    private static array $askedFor = [];

    /** @param string|null $topic Raises only the first notice of this topic, for texts that can be without number */
    public static function once(string $message, string|null $topic = null): void
    {
        $key = $topic ?? $message;
        if (isset(self::$raised[$key])) {
            return;
        }

        self::$raised[$key] = true;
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
     * @param list<string> $refused Keys that GraphQLite 9 has no argument for, and that raise a notice of their own
     * @param list<int|string> $ignored Keys that are not read, in an array whose reader may expect them to be
     */
    public static function arrayArgument(
        string $attribute,
        array $values,
        array $arguments,
        array $aliases = [],
        array $refused = [],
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
        $isReported = array_filter(array_intersect_key($values, array_flip($refused)), static fn (mixed $value): bool => $value !== null) !== [];
        if ($given === [] && $ignored === [] && $isReported) {
            return;
        }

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

    /** The "for" argument of a parameter attribute */
    public static function forArgument(string $attribute, string $for): void
    {
        self::once(sprintf(
            '#[%s(for: "%s")] is deprecated and refused in GraphQLite 9. Remove "for": on a parameter the attribute '
            . 'applies to that parameter, and for a #[SourceField] it is listed under the parameter name in parameterAttributes.',
            $attribute,
            $for,
        ));
    }

    /** Loads a class that attributes are asked for by, which is_a() and instanceof do not, with a notice when there is none */
    public static function loadAttributeClass(string $className): void
    {
        // The attributes of GraphQLite exist, and need no loading under their old names.
        if (isset(self::$askedFor[$className]) || str_starts_with($className, 'TheCodingMachine\GraphQLite\Annotations\\')) {
            return;
        }

        self::$askedFor[$className] = true;
        try {
            if (class_exists($className) || interface_exists($className)) {
                return;
            }
        } catch (Throwable) {
            // It exists but cannot be loaded, which 8.5 did not notice.
            return;
        }

        self::once(sprintf(
            'Attributes of class "%s" were asked for, which does not exist. GraphQLite 9 throws. Check class_exists() first.',
            $className,
        ));
    }

    /** The name of an attribute as it is written on an element */
    public static function shortName(string $className): string
    {
        return substr($className, (int) strrpos('\\' . $className, '\\'));
    }

    /** Lets every notice be raised again, for tests. */
    public static function forget(): void
    {
        self::$raised = [];
        self::$askedFor = [];
    }
}
