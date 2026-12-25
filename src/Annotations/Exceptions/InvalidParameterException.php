<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations\Exceptions;

use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\Exceptions\InvalidParameterException::class) && ! class_exists(InvalidParameterException::class, false)) {
    class_alias(Attributes\Exceptions\InvalidParameterException::class, InvalidParameterException::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\Exceptions\InvalidParameterException. Removed in GraphQLite 10. */
    class InvalidParameterException extends Attributes\Exceptions\InvalidParameterException
    {
    }
}
