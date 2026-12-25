<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes;

use function class_alias;
use function class_exists;

// Loading the class declares this name, unless opcache preloaded the class without running its file
if (class_exists(Attributes\EnumValue::class) && ! class_exists(EnumValue::class, false)) {
    class_alias(Attributes\EnumValue::class, EnumValue::class);
}

if (false) {
    /** @deprecated Use TheCodingMachine\GraphQLite\Attributes\EnumValue. Removed in GraphQLite 10. */
    #[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
    final class EnumValue
    {
        public function __construct(
            public readonly string|null $description = null,
            public readonly string|null $deprecationReason = null,
        ) {
        }
    }
}
