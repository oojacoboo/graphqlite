<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use ArgumentCountError;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Annotations\UseInputType;

class UseInputTypeTest extends TestCase
{
    public function testAnInputTypeIsRequired(): void
    {
        $this->expectException(ArgumentCountError::class);
        new UseInputType();
    }

    public function testPhp8Annotation(): void
    {
        $attribute = new UseInputType('foo');
        $this->assertSame('foo', $attribute->getInputType());
    }
}
