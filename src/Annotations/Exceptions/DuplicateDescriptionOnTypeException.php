<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations\Exceptions;

use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\Exceptions\DuplicateDescriptionOnTypeException::class) && ! class_exists(DuplicateDescriptionOnTypeException::class, false)) {
    class_alias(Attributes\Exceptions\DuplicateDescriptionOnTypeException::class, DuplicateDescriptionOnTypeException::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\Exceptions\DuplicateDescriptionOnTypeException. Removed in GraphQLite 10. */
    class DuplicateDescriptionOnTypeException extends Attributes\Exceptions\DuplicateDescriptionOnTypeException
    {
    }
}
