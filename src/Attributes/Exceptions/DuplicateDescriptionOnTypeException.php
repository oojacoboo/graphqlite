<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes\Exceptions;

use TheCodingMachine\GraphQLite\Annotations;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Annotations\Exceptions\DuplicateDescriptionOnTypeException::class) && ! class_exists(DuplicateDescriptionOnTypeException::class, false)) {
    class_alias(Annotations\Exceptions\DuplicateDescriptionOnTypeException::class, DuplicateDescriptionOnTypeException::class);
}

if (false) {
    /** Never declared; it is here for Composer's class map and static analysis, which only read the file */
    class DuplicateDescriptionOnTypeException extends Annotations\Exceptions\DuplicateDescriptionOnTypeException
    {
    }
}
