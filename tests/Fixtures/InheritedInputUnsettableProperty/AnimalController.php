<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputUnsettableProperty;

use TheCodingMachine\GraphQLite\Annotations\Query;

class AnimalController
{
    #[Query]
    public function houndPup(HoundPup $houndPup): string
    {
        return $houndPup->noise;
    }

    #[Query]
    public function wolfPup(WolfPup $wolfPup): string
    {
        return $wolfPup->noise;
    }

    #[Query]
    public function foxPup(FoxPup $foxPup): string
    {
        return $foxPup->noise;
    }
}
