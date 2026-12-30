<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function class_alias;

/**
 * Fields/Queries/Mutations annotated with this attribute will be hidden from the schema if the user is not logged
 * or has no right associated.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
class HideIfUnauthorized implements MiddlewareAnnotationInterface
{
    public function __construct()
    {
        Deprecation::once(
            '#[HideIfUnauthorized] is deprecated and removed in GraphQLite 9, where the field stays in the schema. Remove it, and #[Logged], #[Right] or '
            . '#[Security] answers with an error instead; or leave the field out with a field middleware that returns null.',
        );
    }
}

class_alias(HideIfUnauthorized::class, 'TheCodingMachine\GraphQLite\Attributes\HideIfUnauthorized');
