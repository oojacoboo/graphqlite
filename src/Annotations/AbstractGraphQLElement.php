<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\AbstractGraphQLElement::class) && ! class_exists(AbstractGraphQLElement::class, false)) {
    class_alias(Attributes\AbstractGraphQLElement::class, AbstractGraphQLElement::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\AbstractGraphQLElement. Removed in GraphQLite 10. */
    abstract class AbstractGraphQLElement extends Attributes\AbstractGraphQLElement
    {
    }
}
