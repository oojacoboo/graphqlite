<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\Type::class) && ! class_exists(Type::class, false)) {
    class_alias(Attributes\Type::class, Type::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\Type. Removed in GraphQLite 10. */
    #[Attribute(Attribute::TARGET_CLASS)]
    class Type extends Attributes\Type
    {
    }
}
