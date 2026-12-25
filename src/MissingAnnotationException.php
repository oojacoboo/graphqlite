<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(MissingAttributeException::class) && ! class_exists(MissingAnnotationException::class, false)) {
    class_alias(MissingAttributeException::class, MissingAnnotationException::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\MissingAttributeException. Removed in GraphQLite 10. */
    class MissingAnnotationException extends MissingAttributeException
    {
    }
}
