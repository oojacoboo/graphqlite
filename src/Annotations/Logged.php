<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;

use function class_alias;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
class Logged implements MiddlewareAnnotationInterface
{
}

class_alias(Logged::class, 'TheCodingMachine\GraphQLite\Attributes\Logged');
