<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use BadMethodCallException;
use TheCodingMachine\GraphQLite\AttributeReader;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_diff_key;
use function array_filter;
use function array_flip;
use function array_is_list;
use function array_key_exists;
use function array_keys;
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
     * What the old array of arguments holds besides them, or null when the first argument is a list of attributes
     *
     * @param mixed[] $attributes
     *
     * @return mixed[]|null
     */
    private static function ignoredByOldArray(array $attributes): array|null
    {
        if (array_key_exists('annotations', $attributes)) {
            throw new BadMethodCallException('"annotations" was removed from #[SourceField] and #[MagicField] in GraphQLite 9. Pass field attributes as attributes: [...] and parameter attributes as parameterAttributes: ["parameterName" => [...]].');
        }

        $others = array_diff_key($attributes, array_flip(self::OLD_ARGUMENTS));

        return count($others) < count($attributes) ? $others : null;
    }

    /**
     * @param mixed[] $attributes
     *
     * @return list<object>
     */
    private static function fieldAttributes(array $attributes): array
    {
        return array_values(array_filter(
            $attributes,
            static fn (mixed $attribute): bool => is_object($attribute) && ! self::isForParameter($attribute),
        ));
    }

    private static function isForParameter(object $attribute): bool
    {
        return AttributeReader::isOnlyForParameters($attribute::class);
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
        if (self::ignoredByOldArray($attributes) !== null) {
            return [];
        }

        // 8.5 ignored every list, so only one that is meant as a list of attributes is refused
        if (! array_is_list($attributes) || ! is_object($attributes[0] ?? null)) {
            return self::fieldAttributes($attributes);
        }

        foreach ($attributes as $attribute) {
            // Its middleware would never see it, and the argument it hides or fills would be published
            if (is_object($attribute) && self::isForParameter($attribute)) {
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
        $ignored = self::ignoredByOldArray($attributes);
        if ($ignored !== null) {
            // What is ignored may be a guard, so every field with ignored keys gets a notice.
            $field = $ignored === [] ? $attribute : sprintf('%s(name: "%s")', $attribute, $name);
            Deprecation::arrayArgument($field, $attributes, self::OLD_ARGUMENTS, ignored: array_keys($ignored));

            return;
        }

        if (count(self::fieldAttributes($attributes)) === count($attributes)) {
            return;
        }

        Deprecation::once(sprintf(
            '#[%s(name: "%s")] ignores the items in its list that are not attributes of a field; GraphQLite 9 refuses them. '
            . 'List the attributes as objects, such as new Logged(), and remove the rest.',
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
