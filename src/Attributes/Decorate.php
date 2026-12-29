<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Annotations;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Annotations\Decorate::class) && ! class_exists(Decorate::class, false)) {
    class_alias(Annotations\Decorate::class, Decorate::class);
}

if (false) {
    /**
     * Never declared; it is here for Composer's class map and static analysis, which only read the file
     *
     * @final In GraphQLite 9 PHP refuses a class that extends it
     */
    #[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
    class Decorate extends Annotations\Decorate
    {
    }
}
