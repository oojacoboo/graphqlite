<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;
use BadMethodCallException;

use function in_array;

/**
 * A field read through the magic method __get() of the source object
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final class MagicField extends AbstractSourceField
{
    /** @param list<object> $attributes Read by the field middlewares, as if they were on the field */
    public function __construct(
        string $name,
        string|null $outputType = null,
        string|null $phpType = null,
        string|null $description = null,
        string|null $sourceName = null,
        array $attributes = [],
    ) {
        // An empty string and '0' count as "not given"
        if (in_array($outputType, [null, '', '0'], true) && in_array($phpType, [null, '', '0'], true)) {
            throw new BadMethodCallException(
                "The #[MagicField] attribute must be passed an output type or a php type.
                For instance: #[MagicField(name: 'phone', outputType: 'String!')]
                or #[MagicField(name: 'phone', phpType: 'string')]",
            );
        }
        if ($outputType !== null && ! in_array($phpType, [null, '', '0'], true)) {
            throw new BadMethodCallException(
                "In a #[MagicField] attribute, you cannot use the outputType and the phpType at the
                same time. For instance: #[MagicField(name: 'phone', outputType: 'String!')]
                or #[MagicField(name: 'phone', phpType: 'string')]",
            );
        }

        parent::__construct($name, $outputType, $phpType, $description, $sourceName, $attributes);
    }

    public function shouldFetchFromMagicProperty(): bool
    {
        return true;
    }
}
