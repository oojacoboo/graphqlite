<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\HideIfUnauthorized::class) && ! class_exists(HideIfUnauthorized::class, false)) {
    class_alias(Attributes\HideIfUnauthorized::class, HideIfUnauthorized::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\HideIfUnauthorized. Removed in GraphQLite 10. */
    #[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
    class HideIfUnauthorized extends Attributes\HideIfUnauthorized
    {
    }
}
