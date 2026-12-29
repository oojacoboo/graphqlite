<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function class_alias;
use function sprintf;

/** @final In GraphQLite 9 PHP refuses a class that extends it */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Field extends AbstractGraphQLElement
{
    private string|null $prefetchMethod;

    /**
     * Input/Output type names for which this fields should be applied to.
     *
     * @var string[]|null
     */
    private array|null $for = null;

    private string|null $description;
    private string|null $inputType;

    /**
     * @param mixed[] $attributes
     * @param string|null $prefetchMethod Removed in GraphQLite 9; pass the arguments after it by name
     * @param string|string[] $for
     */
    public function __construct(
        array $attributes = [],
        string|null $name = null,
        string|null $outputType = null,
        string|null $prefetchMethod = null,
        string|array|null $for = null,
        string|null $description = null,
        string|null $inputType = null,
    ) {
        parent::__construct($attributes, $name, $outputType);

        $this->prefetchMethod = $prefetchMethod ?? $attributes['prefetchMethod'] ?? null;
        if ($this->prefetchMethod !== null) {
            Deprecation::once(sprintf(
                '#[Field(prefetchMethod: "%1$s")] is deprecated and refused in GraphQLite 9. Put #[Prefetch("%1$s")] on the '
                . 'parameter that receives the prefetched data, and make %1$s() public, and static unless the container has '
                . 'its class.',
                $this->prefetchMethod,
            ));
        }

        $this->description = $description ?? $attributes['description'] ?? null;
        $this->inputType = $inputType ?? $attributes['inputType'] ?? null;

        $forValue = $for ?? $attributes['for'] ?? null;
        if (! $forValue) {
            return;
        }

        $this->for = (array) $forValue;
    }

    /**
     * Returns the prefetch method name (the method that will be called to fetch many records at once)
     *
     * @deprecated Read {@see Prefetch} from the parameters of the method. Removed in GraphQLite 9.
     */
    public function getPrefetchMethod(): string|null
    {
        return $this->prefetchMethod;
    }

    /** @return string[]|null */
    public function getFor(): array|null
    {
        return $this->for;
    }

    public function getDescription(): string|null
    {
        return $this->description;
    }

    public function getInputType(): string|null
    {
        return $this->inputType;
    }
}

class_alias(Field::class, 'TheCodingMachine\GraphQLite\Attributes\Field');
