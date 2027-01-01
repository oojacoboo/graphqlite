<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\EnumHiddenCase;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
final class Post
{
    public function __construct(
        #[Field]
        public readonly Moderation|null $moderation,
        #[Field]
        public readonly Origin|null $origin,
    ) {
    }
}
