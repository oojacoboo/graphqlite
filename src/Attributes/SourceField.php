<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;
use BadMethodCallException;
use TheCodingMachine\GraphQLite\AttributeReader;

use function get_debug_type;
use function in_array;
use function is_object;
use function sprintf;

/**
 * A field read from a method or a property of the source object
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class SourceField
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
        // An empty string and '0' count as "not given"
        if (! in_array($outputType, [null, '', '0'], true) && ! in_array($phpType, [null, '', '0'], true)) {
            throw new BadMethodCallException('In a #[SourceField] attribute, you cannot use the outputType and the phpType at the same time. For instance: "#[SourceField(name: \'phone\', outputType: \'String!\')]" or "#[SourceField(name: \'phone\', phpType: \'string\')]"');
        }

        $isMagic = $this instanceof MagicField;
        $holder = sprintf('#[%s(name: "%s")]', $isMagic ? 'MagicField' : 'SourceField', $name);
        $attributes = self::expectObjects($attributes, 'The attributes of ' . $holder);
        foreach ($attributes as $attribute) {
            // Its middleware would never see it, and the argument it hides or fills would be published
            if (AttributeReader::isOnlyForParameters($attribute::class)) {
                throw new BadMethodCallException(sprintf(
                    'The attributes of %s must be attributes of the field, and %s is for a parameter. %s '
                    . 'If a field middleware reads it, add Attribute::TARGET_METHOD to its targets instead.',
                    $holder,
                    $attribute::class,
                    $isMagic ? 'A magic field has no parameters; remove it.' : 'Pass it as parameterAttributes: ["parameterName" => [...]].',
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
    public function shouldFetchFromMagicProperty(): bool
    {
        return false;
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
