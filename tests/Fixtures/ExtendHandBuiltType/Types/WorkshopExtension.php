<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Types;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Models\Gadget;

/** Extends a hand-built type that no class maps to */
#[ExtendType(name: 'Workshop')]
final class WorkshopExtension
{
    #[Field]
    public function motto(Gadget $gadget): string
    {
        return 'We mend every ' . $gadget->label;
    }
}
