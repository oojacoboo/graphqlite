<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Annotations;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Annotations\Logged::class) && ! class_exists(Logged::class, false)) {
    class_alias(Annotations\Logged::class, Logged::class);
}

if (false) {
    /** Never declared; it is here for Composer's class map and static analysis, which only read the file */
    #[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
    class Logged extends Annotations\Logged
    {
    }
}
