<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\EnumHiddenDefault;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
final class PostFilter
{
    public function __construct(
        #[Field]
        public readonly string $title = 'any',
        #[Field]
        public readonly Moderation $moderation = Moderation::Muted,
    ) {
    }
}
