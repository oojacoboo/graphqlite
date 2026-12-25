<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\Prefetch::class) && ! class_exists(Prefetch::class, false)) {
    class_alias(Attributes\Prefetch::class, Prefetch::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\Prefetch. Removed in GraphQLite 10. */
    #[Attribute(Attribute::TARGET_PARAMETER)]
    class Prefetch extends Attributes\Prefetch
    {
    }
}
