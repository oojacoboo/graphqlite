<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Shared;

use TheCodingMachine\GraphQLite\Annotations\Security;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\Broken;

/** Outside the scanned namespaces, where 8.5 never loads the attributes of a parent class. */
#[Broken]
#[Security('false')]
abstract class BaseController
{
}
