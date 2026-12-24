<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(MissingAnnotationException::class) && ! class_exists(MissingAttributeException::class, false)) {
    class_alias(MissingAnnotationException::class, MissingAttributeException::class);
}

if (false) {
    /** Never declared; it is here for Composer's class map and static analysis, which only read the file */
    class MissingAttributeException extends MissingAnnotationException
    {
    }
}
