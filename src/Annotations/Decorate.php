<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\Decorate::class) && ! class_exists(Decorate::class, false)) {
    class_alias(Attributes\Decorate::class, Decorate::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\Decorate. Removed in GraphQLite 10. */
    #[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
    class Decorate extends Attributes\Decorate
    {
    }
}
