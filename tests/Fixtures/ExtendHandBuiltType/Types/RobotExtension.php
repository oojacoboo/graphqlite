<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Types;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Models\Robot;

#[ExtendType(class: Robot::class)]
final class RobotExtension
{
    #[Field]
    public function wheels(Robot $robot): int
    {
        return 6;
    }

    /** Replaces a field of the hand-built type */
    #[Field]
    public function motto(Robot $robot): string
    {
        return 'extended';
    }
}
