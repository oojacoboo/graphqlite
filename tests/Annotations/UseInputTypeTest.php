<?php

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use BadMethodCallException;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Annotations\UseInputType;

class UseInputTypeTest extends TestCase
{

    public function testException(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('The #[UseInputType] attribute must be passed an input type. For instance: #[UseInputType("MyInputType")]');
        new UseInputType([]);
    }

    public function testPhp8Annotation(): void
    {
        $attribute = new UseInputType('foo');
        $this->assertSame('foo', $attribute->getInputType());
    }
}
