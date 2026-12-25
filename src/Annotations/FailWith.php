<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\FailWith::class) && ! class_exists(FailWith::class, false)) {
    class_alias(Attributes\FailWith::class, FailWith::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\FailWith. Removed in GraphQLite 10. */
    #[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
    class FailWith extends Attributes\FailWith
    {
    }
}
