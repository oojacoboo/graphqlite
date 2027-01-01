<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Security;
use TheCodingMachine\GraphQLite\Undefined;

#[Input]
class UpdateArticleInput
{
    /** @param list<string>|Undefined|null $tags */
    public function __construct(
        #[Field]
        #[Security("magazine != 'NYTimes'")]
        public readonly string|Undefined|null $magazine = Undefined::VALUE,
        #[Field]
        public readonly string $summary = 'default',
        #[Field]
        public readonly array|Undefined|null $tags = Undefined::VALUE,
    )
    {
    }
}
