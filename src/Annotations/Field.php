<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\Field::class) && ! class_exists(Field::class, false)) {
    class_alias(Attributes\Field::class, Field::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\Field. Removed in GraphQLite 10. */
    #[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
    class Field extends Attributes\Field
    {
    }
}
