<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations\Exceptions;

use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\Exceptions\ClassNotFoundException::class) && ! class_exists(ClassNotFoundException::class, false)) {
    class_alias(Attributes\Exceptions\ClassNotFoundException::class, ClassNotFoundException::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\Exceptions\ClassNotFoundException. Removed in GraphQLite 10. */
    class ClassNotFoundException extends Attributes\Exceptions\ClassNotFoundException
    {
    }
}
