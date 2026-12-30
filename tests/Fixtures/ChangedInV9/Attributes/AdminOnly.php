<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Annotations\Right;

#[Attribute(Attribute::TARGET_METHOD)]
final class AdminOnly extends Right
{
    public function __construct()
    {
        parent::__construct('ADMIN');
    }
}
