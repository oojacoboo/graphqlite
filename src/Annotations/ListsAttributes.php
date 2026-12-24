<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use BadMethodCallException;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_diff_key;
use function array_flip;
use function array_values;
use function count;
use function get_debug_type;
use function is_object;
use function sprintf;

/**
 * The attributes a #[SourceField] or #[MagicField] lists for its field
 *
 * @internal
 */
trait ListsAttributes
{
    private const OLD_ARGUMENTS = ['name', 'outputType', 'phpType', 'description', 'sourceName'];

    /**
     * What the first argument holds besides the old array of arguments, whatever its keys, so that no guard is lost
     *
     * @param mixed[] $attributes
     *
     * @return list<mixed>
     */
    private static function withoutOldArguments(array $attributes): array
    {
        return array_values(array_diff_key($attributes, array_flip([...self::OLD_ARGUMENTS, 'annotations'])));
    }

    /**
     * The first argument when it lists attributes, or nothing when it is the old array of arguments
     *
     * @param mixed[] $attributes
     * @param string $parameterAdvice What to do with an attribute that belongs to a parameter
     *
     * @return list<object>
     */
    private static function listedAttributes(array $attributes, string $holder, string $parameterAdvice): array
    {
        $attributes = self::withoutOldArguments($attributes);
        if ($attributes === [] || ! is_object($attributes[0])) {
            return [];
        }

        foreach ($attributes as $attribute) {
            // Its middleware would never see it, and the argument it hides or fills would be published
            if ($attribute instanceof ParameterAnnotationInterface && ! ($attribute instanceof MiddlewareAnnotationInterface)) {
                throw new BadMethodCallException(sprintf(
                    'The attributes of %s must be attributes of the field, and %s is for a parameter. %s',
                    $holder,
                    $attribute::class,
                    $parameterAdvice,
                ));
            }
        }

        return self::expectObjects($attributes, 'The attributes of ' . $holder);
    }

    /** @param mixed[] $attributes */
    private static function deprecateArrayArgument(string $attribute, string $name, array $attributes): void
    {
        $listed = self::withoutOldArguments($attributes);
        if (count($listed) < count($attributes)) {
            // An empty list of annotations raises no notice of its own.
            $refused = empty($attributes['annotations']) ? [] : ['annotations'];
            Deprecation::arrayArgument($attribute, $attributes, self::OLD_ARGUMENTS, refused: $refused);

            return;
        }

        if ($listed === [] || is_object($listed[0])) {
            return;
        }

        Deprecation::once(sprintf(
            '#[%s(name: "%s")] ignores the list it is given, because the first item is not an object; GraphQLite 9 refuses it. '
            . 'List the attributes as objects, such as new Logged(), or remove the list.',
            $attribute,
            $name,
        ));
    }

    /**
     * @param mixed[] $attributes
     *
     * @return list<object>
     */
    private static function expectObjects(array $attributes, string $subject): array
    {
        $objects = [];
        foreach ($attributes as $attribute) {
            if (! is_object($attribute)) {
                throw new BadMethodCallException(sprintf(
                    '%s must be objects, such as new Logged(); %s given.',
                    $subject,
                    get_debug_type($attribute),
                ));
            }
            $objects[] = $attribute;
        }

        return $objects;
    }
}
