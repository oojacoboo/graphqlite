<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\OldAttributeNamesInTraits\Catalog;

use TheCodingMachine\GraphQLite\Tests\Fixtures\OldAttributeNamesInTraits\Pricing\PriceTrait;

/** A trait between the class and the trait with the guards, in a namespace of its own. */
trait ProductTrait
{
    use PriceTrait;
}
