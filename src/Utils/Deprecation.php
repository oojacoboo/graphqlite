<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Utils;

use ReflectionClass;
use ReflectionClassConstant;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\Annotations\AbstractGraphQLElement;
use TheCodingMachine\GraphQLite\Annotations\HideIfUnauthorized;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotationInterface;
use Throwable;

use function array_filter;
use function array_flip;
use function array_intersect_key;
use function array_key_exists;
use function array_map;
use function class_exists;
use function get_parent_class;
use function implode;
use function in_array;
use function interface_exists;
use function is_a;
use function preg_replace;
use function sprintf;
use function str_starts_with;
use function strlen;
use function strncasecmp;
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
    private const OLD_NAMESPACE = 'TheCodingMachine\GraphQLite\Annotations\\';
    private const NEW_NAMESPACE = 'TheCodingMachine\GraphQLite\Attributes\\';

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

    /**
     * An attribute that is written with its old name, or whose class extends one of GraphQLite's
     *
     * Call it for an attribute that is about to be loaded, because this looks for the class under its new name.
     *
     * @param string $name The name as written, which is what {@see \ReflectionAttribute::getName()} returns
     * @param ReflectionClass<object>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element
     */
    public static function attribute(
        string $name,
        ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element,
    ): void
    {
        if (strncasecmp($name, self::OLD_NAMESPACE, strlen(self::OLD_NAMESPACE)) !== 0) {
            self::subclass($name, $element);

            return;
        }

        $newName = self::NEW_NAMESPACE . substr($name, strlen(self::OLD_NAMESPACE));
        if (! class_exists($newName)) {
            return;
        }

        self::once(sprintf(
            '#[%s] on %s: this name is deprecated and removed in GraphQLite 9. Use %s, the same class.',
            $name,
            self::describe($element),
            $newName,
        ), $name);
    }

    /**
     * An attribute whose class extends one of GraphQLite's, which are final in GraphQLite 9
     *
     * A class that is not loaded yet raises nothing: PHP stops when it loads a class it cannot link.
     *
     * @param ReflectionClass<object>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element
     */
    public static function subclass(
        string $className,
        ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element,
    ): void
    {
        if (! class_exists($className, false)) {
            return;
        }

        for ($parent = get_parent_class($className); $parent !== false; $parent = get_parent_class($parent)) {
            // GraphQLite 9 keeps the first one open, and the second one, which it removes, raises its own notice
            if (! str_starts_with($parent, self::OLD_NAMESPACE) || in_array($parent, [AbstractGraphQLElement::class, HideIfUnauthorized::class], true)) {
                continue;
            }

            self::once(sprintf(
                '#[%1$s] on %2$s extends #[%3$s]. GraphQLite 9 makes its attributes final, so PHP refuses to load this class there. Use '
                . '#[%3$s] itself%4$s.',
                $className,
                self::describe($element),
                self::shortName($parent),
                is_a($parent, MiddlewareAnnotationInterface::class, true) ? ', or write an attribute of your own that a field middleware reads' : '',
            ), $className);

            return;
        }
    }

    /** @param ReflectionClass<object>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element */
    private static function describe(ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element): string
    {
        if ($element instanceof ReflectionClass) {
            return $element->getName();
        }

        $member = ($element->getDeclaringClass()?->getName() ?? '') . '::';

        return match (true) {
            $element instanceof ReflectionMethod => $member . $element->getName() . '()',
            $element instanceof ReflectionProperty => $member . '$' . $element->getName(),
            $element instanceof ReflectionParameter => $member . $element->getDeclaringFunction()->getName() . '($' . $element->getName() . ')',
            default => $member . $element->getName(),
        };
    }

    /** Loads a class that attributes are asked for by, which is_a() and instanceof do not, with a notice when there is none */
    public static function loadAttributeClass(string $className): void
    {
        // The attributes of GraphQLite exist, and need no loading under their old names.
        if (isset(self::$askedFor[$className]) || str_starts_with($className, self::OLD_NAMESPACE)) {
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
