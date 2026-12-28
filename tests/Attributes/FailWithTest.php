<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Attributes;

use ArgumentCountError;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use TheCodingMachine\GraphQLite\Attributes\FailWith;

class FailWithTest extends TestCase
{
    public function testAValueIsRequired(): void
    {
        $this->expectException(ArgumentCountError::class);
        new FailWith();
    }

    public function testAnArrayIsAValue(): void
    {
        $this->assertSame([], (new FailWith([]))->getValue());
        $this->assertSame(['value' => null], (new FailWith(['value' => null]))->getValue());
    }

    public function testPhp8Annotation(): void
    {
        $method = new ReflectionMethod(self::class, 'method1');
        $failWith = $method->getAttributes()[0]->newInstance();
        $this->assertSame(null, $failWith->getValue());
    }

    #[FailWith(value: null)]
    public function method1(): void
    {
    }
}
