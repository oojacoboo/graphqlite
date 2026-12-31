<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use BadMethodCallException;
use TheCodingMachine\GraphQLite\AttributeReader;

use function get_debug_type;
use function is_object;
use function sprintf;

/**
 * Shared base for {@see SourceField} and {@see MagicField}
 *
 * Those are the only two read as attributes: another attribute class that extends this one is skipped.
 */
abstract class AbstractSourceField
{
    private readonly AttributeBag $attributes;

    /**
     * @param list<object> $attributes Read by the field middlewares, as if they were on the field
     * @param array<string, list<object>> $parameterAttributes Key: the name of the parameter
     */
    public function __construct(
        private readonly string $name,
        private readonly string|null $outputType = null,
        private readonly string|null $phpType = null,
        private readonly string|null $description = null,
        private readonly string|null $sourceName = null,
        array $attributes = [],
        private array $parameterAttributes = [],
    ) {
        $isMagic = $this->shouldFetchFromMagicProperty();
        $holder = sprintf('#[%s(name: "%s")]', $isMagic ? 'MagicField' : 'SourceField', $name);
        $attributes = self::expectObjects($attributes, 'The attributes of ' . $holder);
        foreach ($attributes as $attribute) {
            // Its middleware would never see it, and the argument it hides or fills would be published
            $isOnlyForParameters = AttributeReader::isOnlyForParameters($attribute::class);
            if ($isOnlyForParameters || AttributeReader::namesItsParameter($attribute::class)) {
                throw new BadMethodCallException(sprintf(
                    'The attributes of %s must be attributes of the field, and %s is for a parameter. %s '
                    . 'If a field middleware reads it, %s instead.',
                    $holder,
                    $attribute::class,
                    $isMagic ? 'A magic field has no parameters; remove it.' : 'Pass it as parameterAttributes: ["parameterName" => [...]].',
                    $isOnlyForParameters ? 'add Attribute::TARGET_METHOD to its targets' : 'rename or remove its getTarget()',
                ));
            }
        }

        $this->attributes = new AttributeBag($attributes);

        foreach ($parameterAttributes as $parameter => $attributesOfParameter) {
            $this->parameterAttributes[$parameter] = self::expectObjects(
                $attributesOfParameter,
                sprintf('The attributes of parameter "%s" in %s', $parameter, $holder),
            );
        }
    }

    /**
     * Returns the name of the GraphQL query/mutation/field.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Returns the GraphQL return type of the field (as a string).
     * The string is the GraphQL output type name.
     */
    public function getOutputType(): string|null
    {
        return $this->outputType;
    }

    /**
     * Returns the PHP return type of the field (as a string).
     * The string is the PHPDoc for the PHP type.
     */
    public function getPhpType(): string|null
    {
        return $this->phpType;
    }

    /**
     * Returns the description of the GraphQL query/mutation/field.
     */
    public function getDescription(): string|null
    {
        return $this->description;
    }

    /**
     * Returns the property name in the source class
     */
    public function getSourceName(): string|null
    {
        return $this->sourceName;
    }

    public function getAttributes(): AttributeBag
    {
        return $this->attributes;
    }

    /** @return array<string, list<object>> Key: the name of the parameter */
    public function getParameterAttributes(): array
    {
        return $this->parameterAttributes;
    }

    /** Whether the field is read through __get(); it then needs an output type or a PHP type */
    abstract public function shouldFetchFromMagicProperty(): bool;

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
