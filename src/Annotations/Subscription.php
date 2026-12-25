<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\Subscription::class) && ! class_exists(Subscription::class, false)) {
    class_alias(Attributes\Subscription::class, Subscription::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\Subscription. Removed in GraphQLite 10. */
    #[Attribute(Attribute::TARGET_METHOD)]
    class Subscription extends Attributes\Subscription
    {
    }
}
