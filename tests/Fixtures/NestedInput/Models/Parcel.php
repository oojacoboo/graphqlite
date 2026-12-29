<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\NestedInput\Models;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
final class Parcel
{
    #[Field]
    public Address $sender;

    public function __construct(
        #[Field]
        public readonly Address $recipient,
    ) {
    }
}
