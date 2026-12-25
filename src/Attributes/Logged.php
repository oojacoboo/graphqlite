<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;

use function class_alias;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
class Logged
{
}

class_alias(Logged::class, 'TheCodingMachine\GraphQLite\Annotations\Logged');
