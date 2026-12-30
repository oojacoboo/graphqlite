<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Annotations;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Annotations\Subscription::class) && ! class_exists(Subscription::class, false)) {
    class_alias(Annotations\Subscription::class, Subscription::class);
}

if (false) {
    /**
     * Never declared; it is here for Composer's class map and static analysis, which only read the file
     *
     * @final In GraphQLite 9 PHP refuses a class that extends it
     */
    #[Attribute(Attribute::TARGET_METHOD)]
    class Subscription extends Annotations\Subscription
    {
    }
}
