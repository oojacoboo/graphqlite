<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\UntypedImplementation;

use TheCodingMachine\GraphQLite\Annotations\Query;

class VehicleController
{
    #[Query]
    public function car(): Vehicle
    {
        return new SportsCar();
    }

    #[Query]
    public function truck(): Vehicle
    {
        return new Truck();
    }

    #[Query]
    public function boat(): Boat
    {
        return new Kayak();
    }

    #[Query]
    public function aircraft(): Aircraft
    {
        return new Kite();
    }
}
