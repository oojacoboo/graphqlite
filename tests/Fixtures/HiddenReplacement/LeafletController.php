<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\Query;

class LeafletController
{
    #[Query]
    public function leaflet(): Leaflet
    {
        return new Leaflet();
    }
}
