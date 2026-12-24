<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use TheCodingMachine\GraphQLite\InputObjectTypeDescriptor;
use TheCodingMachine\GraphQLite\Types\MutableInputObjectType;

/**
 * @deprecated Write a directive that implements BehavioralInputObjectTypeDirective. Removed in GraphQLite 9.
 *
 * @unstable See https://graphqlite.thecodingmachine.io/docs/semver.html
 */
interface InputObjectTypeHandlerInterface
{
    public function handle(InputObjectTypeDescriptor $descriptor): MutableInputObjectType;
}
