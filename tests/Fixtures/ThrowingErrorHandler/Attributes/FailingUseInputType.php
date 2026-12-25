<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Annotations\UseInputType;

#[Attribute(Attribute::TARGET_PARAMETER)]
final class FailingUseInputType extends UseInputType
{
    public function __construct(string $inputType)
    {
        Failure::raise('UseInputType');

        parent::__construct(inputType: $inputType);
    }
}
