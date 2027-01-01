<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\OldAttributeNamesInTraits\Pricing;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Query;

/** Guards left below an import that is gone, on every kind of member. */
trait PriceTrait
{
    #[Field]
    #[Annotations\Logged]
    public float $margin = 0.4;

    #[Query]
    #[Annotations\Logged]
    public function purchasePrice(): string
    {
        return 'secret';
    }

    #[Query]
    public function priceFor(#[Annotations\HideParameter] string $contact = ''): string
    {
        return 'secret';
    }
}
