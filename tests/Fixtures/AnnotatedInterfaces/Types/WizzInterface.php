<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AnnotatedInterfaces\Types;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
interface WizzInterface
{
    #[Field]
    public function getWizz(): string;
}
