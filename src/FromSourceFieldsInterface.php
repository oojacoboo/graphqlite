<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use TheCodingMachine\GraphQLite\Attributes\MagicField;
use TheCodingMachine\GraphQLite\Attributes\SourceField;

/**
 * This interface exposes dynamically a list of SourceFields.
 * It can be used as an alternative to the #[SourceField] attribute when the list of source fields is dynamic.
 *
 * Note: whenever possible, it is advised to NOT use this interface and instead rely on the #[SourceField] attribute.
 */
interface FromSourceFieldsInterface
{
    /**
     * Dynamically returns the array of source fields to be fetched from the original object.
     *
     * @return array<SourceField|MagicField>
     */
    public function getSourceFields(): array;
}
