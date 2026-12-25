<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\Factory::class) && ! class_exists(Factory::class, false)) {
    class_alias(Attributes\Factory::class, Factory::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\Factory. Removed in GraphQLite 10. */
    #[Attribute(Attribute::TARGET_METHOD)]
    class Factory extends Attributes\Factory
    {
    }
}
