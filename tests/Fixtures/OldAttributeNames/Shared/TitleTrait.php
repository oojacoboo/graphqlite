<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\OldAttributeNames\Shared;

use TheCodingMachine\GraphQLite\Attributes\Field;

/** A trait in another namespace than the class that uses it, with a guard left below an import that is gone. */
trait TitleTrait
{
    #[Field]
    #[Annotations\Logged]
    public function title(): string
    {
        return 'secret';
    }
}
