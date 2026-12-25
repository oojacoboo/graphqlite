<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ClassMapping\InputAndNamedType;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Type;

/** Has an input type, and an output type that is not the default one. */
#[Type(name: 'ReportSummary', default: false)]
#[Input]
class Report
{
    #[Field]
    public string $title = 'Report';
}
