<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use TheCodingMachine\GraphQLite\Annotations;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Annotations\AbstractGraphQLElement::class) && ! class_exists(AbstractGraphQLElement::class, false)) {
    class_alias(Annotations\AbstractGraphQLElement::class, AbstractGraphQLElement::class);
}

if (false) {
    /** Never declared; it is here for Composer's class map and static analysis, which only read the file */
    abstract class AbstractGraphQLElement extends Annotations\AbstractGraphQLElement
    {
    }
}
