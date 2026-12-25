<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendListedType;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Models\Gadget;

/** The target of WorkshopExtension, for a type mapper other than the one that finds the extension */
#[Type(class: Gadget::class, name: 'Workshop', default: false)]
final class WorkshopType
{
    #[Field]
    public function label(Gadget $gadget): string
    {
        return $gadget->label;
    }
}
