<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

/**
 * Annotations implementing this interface are targeting a single parameter.
 *
 * @deprecated Leave it out, with getTarget(), and read the attribute with AttributeBag::all() or get() in a parameter
 * middleware. Removed in GraphQLite 9.
 */
interface ParameterAnnotationInterface
{
    /**
     * Returns the name of the targeted parameter (without the leading "$")
     */
    public function getTarget(): string;
}
