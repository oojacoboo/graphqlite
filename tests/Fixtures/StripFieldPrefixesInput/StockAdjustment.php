<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\StripFieldPrefixesInput;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
class StockAdjustment
{
    private int $delta = 0;

    #[Field]
    public function assignDelta(int $delta): void
    {
        $this->delta = $delta;
    }

    public function getDelta(): int
    {
        return $this->delta;
    }
}
