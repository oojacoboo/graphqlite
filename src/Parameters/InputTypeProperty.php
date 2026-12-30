<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Parameters;

use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\Type;
use TheCodingMachine\GraphQLite\Types\ArgumentResolver;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

/** @deprecated Type against {@see InputTypeParameter}, its parent. Removed in GraphQLite 9. */
class InputTypeProperty extends InputTypeParameter
{
    public function __construct(
        private readonly string $propertyName,
        string $fieldName,
        InputType&Type $type,
        string $description,
        bool $hasDefaultValue,
        mixed $defaultValue,
        bool $defaultValueImplicit,
        ArgumentResolver $argumentResolver,
        bool $refusesNull = false,
        bool $acceptsUndefined = false,
    )
    {
        parent::__construct(
            $fieldName,
            $type,
            $description,
            $hasDefaultValue,
            $defaultValue,
            $defaultValueImplicit,
            $argumentResolver,
            $refusesNull,
            $acceptsUndefined,
        );
    }

    /** @deprecated Read the name of the ReflectionProperty you passed to mapInputProperty(). Removed in GraphQLite 9. */
    public function getPropertyName(): string
    {
        Deprecation::removed(
            'InputTypeProperty::getPropertyName()',
            'Read the name of the ReflectionProperty you passed to mapInputProperty().',
        );

        return $this->propertyName;
    }
}
