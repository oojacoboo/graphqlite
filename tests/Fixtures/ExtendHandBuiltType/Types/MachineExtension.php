<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Types;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Models\Machine;

#[ExtendType(class: Machine::class)]
final class MachineExtension
{
    #[Field]
    public function wheels(Machine $machine): int
    {
        return 4;
    }
}
