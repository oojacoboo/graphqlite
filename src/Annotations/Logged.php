<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\Logged::class) && ! class_exists(Logged::class, false)) {
    class_alias(Attributes\Logged::class, Logged::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\Logged. Removed in GraphQLite 10. */
    #[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
    class Logged extends Attributes\Logged
    {
    }
}
