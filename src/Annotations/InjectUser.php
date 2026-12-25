<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\InjectUser::class) && ! class_exists(InjectUser::class, false)) {
    class_alias(Attributes\InjectUser::class, InjectUser::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\InjectUser. Removed in GraphQLite 10. */
    #[Attribute(Attribute::TARGET_PARAMETER)]
    class InjectUser extends Attributes\InjectUser
    {
    }
}
