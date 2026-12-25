<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use BadMethodCallException;
use TheCodingMachine\GraphQLite\Attributes\AttributeBag;

use function class_alias;
use function sprintf;

/**
 * SourceFields are fields that are directly source from the base object into GraphQL.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class MagicField implements SourceFieldInterface
{
    use ListsAttributes;

    private string $name;
    private string|null $outputType;
    private string|null $phpType;
    private string|null $description;
    private string|null $sourceName;

    private AttributeBag $attributes;

    /** @param mixed[] $attributes The attributes of the field, as a list of objects */
    public function __construct(
        array $attributes = [],
        string|null $name = null,
        string|null $outputType = null,
        string|null $phpType = null,
        string|null $description = null,
        string|null $sourceName = null,
    ) {
        $name = $attributes['name'] ?? $name;
        if (! $name) {
            throw new BadMethodCallException(
                'The #[MagicField] attribute must be passed a name. For instance: #[MagicField(name: "phone")]',
            );
        }

        $this->name = $name;
        $this->outputType = $attributes['outputType'] ?? $outputType ?? null;
        $this->phpType = $attributes['phpType'] ?? $phpType ?? null;
        $this->description = $attributes['description'] ?? $description ?? null;
        $this->sourceName = $attributes['sourceName'] ?? $sourceName ?? null;

        if (! $this->outputType && ! $this->phpType) {
            throw new BadMethodCallException(
                "The #[MagicField] attribute must be passed an output type or a php type.
                For instance: #[MagicField(name: 'phone', outputType: 'String!')]
                or #[MagicField(name: 'phone', phpType: 'string')]",
            );
        }
        if (isset($this->outputType) && $this->phpType) {
            throw new BadMethodCallException(
                "In a #[MagicField] attribute, you cannot use the outputType and the phpType at the
                same time. For instance: #[MagicField(name: 'phone', outputType: 'String!')]
                or #[MagicField(name: 'phone', phpType: 'string')]",
            );
        }
        $this->attributes = new AttributeBag(self::listedAttributes(
            $attributes,
            sprintf('#[MagicField(name: "%s")]', $this->name),
            'A magic field has no parameters; remove it.',
        ));
        self::deprecateArrayArgument('MagicField', $this->name, $attributes);
    }

    /**
     * Returns the name of the GraphQL query/mutation/field.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Returns the GraphQL return type of the property (as a string).
     * The string is the GraphQL output type name.
     */
    public function getOutputType(): string|null
    {
        return $this->outputType;
    }

    /**
     * Returns the PHP return type of the property (as a string).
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

    /** @return array{} A magic field has no parameters */
    public function getParameterAttributes(): array
    {
        return [];
    }

    public function shouldFetchFromMagicProperty(): bool
    {
        return true;
    }
}

class_alias(MagicField::class, 'TheCodingMachine\GraphQLite\Attributes\MagicField');
