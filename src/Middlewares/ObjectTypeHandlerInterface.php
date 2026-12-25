<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use TheCodingMachine\GraphQLite\ObjectTypeDescriptor;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;

/**
 * Removed in GraphQLite 9, where BehavioralObjectTypeDirective::applyToObjectType() gets no handler.
 *
 * @unstable See https://graphqlite.thecodingmachine.io/docs/semver.html
 */
interface ObjectTypeHandlerInterface
{
    public function handle(ObjectTypeDescriptor $descriptor): MutableObjectType;
}
