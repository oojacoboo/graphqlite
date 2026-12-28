<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\DocblockTypes;

use TheCodingMachine\GraphQLite\Attributes\Input;

/** An input only, which cannot be mapped to an output type. */
#[Input]
final class DraftFeed extends Feed
{
}
