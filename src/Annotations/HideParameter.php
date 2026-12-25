<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\HideParameter::class) && ! class_exists(HideParameter::class, false)) {
    class_alias(Attributes\HideParameter::class, HideParameter::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\HideParameter. Removed in GraphQLite 10. */
    #[Attribute(Attribute::TARGET_PARAMETER)]
    class HideParameter extends Attributes\HideParameter
    {
    }
}
