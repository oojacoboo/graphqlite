<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\SubclassedGuard;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes\Right;

/** A guard that GraphQLite 8 allowed */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_PROPERTY)]
class AdminOnly extends Right
{
    public function __construct()
    {
        parent::__construct('ADMIN');
    }
}
