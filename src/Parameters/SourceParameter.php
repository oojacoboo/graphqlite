<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Parameters;

use GraphQL\Type\Definition\ResolveInfo;

/**
 * Typically the first parameter of "external" fields that will be filled with the Source object.
 *
 * @deprecated In GraphQLite 9 the resolver passes the source itself.
 */
class SourceParameter implements ParameterInterface
{
    /** @param array<string, mixed> $args */
    public function resolve(object|null $source, array $args, mixed $context, ResolveInfo $info): object|null
    {
        return $source;
    }
}
