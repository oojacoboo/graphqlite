<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\SourceField::class) && ! class_exists(SourceField::class, false)) {
    class_alias(Attributes\SourceField::class, SourceField::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\SourceField. Removed in GraphQLite 10. */
    #[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
    class SourceField extends Attributes\SourceField
    {
    }
}
