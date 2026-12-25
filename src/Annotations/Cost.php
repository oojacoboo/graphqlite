<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\Cost::class) && ! class_exists(Cost::class, false)) {
    class_alias(Attributes\Cost::class, Cost::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\Cost. Removed in GraphQLite 10. */
    #[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
    class Cost extends Attributes\Cost
    {
    }
}
