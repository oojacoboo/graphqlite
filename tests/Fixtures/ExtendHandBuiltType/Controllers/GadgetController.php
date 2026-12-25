<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Controllers;

use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Models\Gadget;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Models\Machine;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Models\Robot;

final class GadgetController
{
    #[Query]
    public function gadget(): Gadget
    {
        return new Gadget('lamp');
    }

    /** @return Gadget[] */
    #[Query]
    public function gadgets(): array
    {
        return [new Gadget('desk'), new Gadget('chair')];
    }

    #[Query]
    public function machine(): Machine
    {
        return new Robot('Marvin');
    }

    #[Query(outputType: 'Workshop')]
    public function workshop(): Gadget
    {
        return new Gadget('lamp');
    }
}
