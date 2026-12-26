<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsRenamed;

use TheCodingMachine\GraphQLite\Annotations\SourceField;

/** Has no type: the types below read its source field. */
#[SourceField(name: 'sound')]
class Living
{
    public function getSound(): string
    {
        return 'open';
    }
}
