<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\Mutation::class) && ! class_exists(Mutation::class, false)) {
    class_alias(Attributes\Mutation::class, Mutation::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\Mutation. Removed in GraphQLite 10. */
    #[Attribute(Attribute::TARGET_METHOD)]
    class Mutation extends Attributes\Mutation
    {
    }
}
