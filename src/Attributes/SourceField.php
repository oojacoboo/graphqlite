<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;
use BadMethodCallException;

use function in_array;

/**
 * A field read from a method or a property of the source object
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final class SourceField extends AbstractSourceField
{
    /**
     * @param list<object> $attributes Read by the field middlewares, as if they were on the field
     * @param array<string, list<object>> $parameterAttributes Key: the name of the parameter
     */
    public function __construct(
        string $name,
        string|null $outputType = null,
        string|null $phpType = null,
        string|null $description = null,
        string|null $sourceName = null,
        array $attributes = [],
        array $parameterAttributes = [],
    ) {
        // An empty string and '0' count as "not given"
        if (! in_array($outputType, [null, '', '0'], true) && ! in_array($phpType, [null, '', '0'], true)) {
            throw new BadMethodCallException('In a #[SourceField] attribute, you cannot use the outputType and the phpType at the same time. For instance: "#[SourceField(name: \'phone\', outputType: \'String!\')]" or "#[SourceField(name: \'phone\', phpType: \'string\')]"');
        }

        parent::__construct($name, $outputType, $phpType, $description, $sourceName, $attributes, $parameterAttributes);
    }

    public function shouldFetchFromMagicProperty(): bool
    {
        return false;
    }
}
