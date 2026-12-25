<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\TooManyAttributesException::class) && ! class_exists(TooManyAnnotationsException::class, false)) {
    class_alias(Attributes\TooManyAttributesException::class, TooManyAnnotationsException::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\TooManyAttributesException. Removed in GraphQLite 10. */
    class TooManyAnnotationsException extends Attributes\TooManyAttributesException
    {
    }
}
