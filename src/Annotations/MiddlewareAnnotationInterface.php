<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

/**
 * A marker interface for annotations meant to be used in middlewares
 *
 * @deprecated Leave it out and read the attribute with getAttributes() on the field descriptor, which answers an
 * {@see \TheCodingMachine\GraphQLite\Attributes\AttributeBag}. Removed in GraphQLite 9.
 */
interface MiddlewareAnnotationInterface
{
}
