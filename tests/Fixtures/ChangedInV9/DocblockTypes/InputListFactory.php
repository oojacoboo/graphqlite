<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\DocblockTypes;

use TheCodingMachine\GraphQLite\Annotations\Factory;

final class InputListFactory
{
    #[Factory]
    public function createInputList(string $names): InputList
    {
        return new InputList();
    }
}
