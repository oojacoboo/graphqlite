<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use BadMethodCallException;

use function array_is_list;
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
    /**
     * The first argument when it is a list of attributes, or nothing when it is the old array of arguments
     *
     * @param mixed[] $attributes
     * @param string $parameterAdvice What to do with an attribute that belongs to a parameter
     *
     * @return list<object>
     */
    private static function listedAttributes(array $attributes, string $holder, string $parameterAdvice): array
    {
        if ($attributes === [] || ! array_is_list($attributes) || ! is_object($attributes[0])) {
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
