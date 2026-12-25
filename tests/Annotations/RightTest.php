<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use ArgumentCountError;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use TheCodingMachine\GraphQLite\Annotations\Right;

class RightTest extends TestCase
{
    public function testANameIsRequired(): void
    {
        $this->expectException(ArgumentCountError::class);
        new Right();
    }

    public function testPhp8Annotation(): void
    {
        $method = new ReflectionMethod(self::class, 'method1');
        $right = $method->getAttributes()[0]->newInstance();
        $this->assertSame('foo', $right->getName());

        $method = new ReflectionMethod(self::class, 'method2');
        $right = $method->getAttributes()[0]->newInstance();
        $this->assertSame('foo', $right->getName());
    }

    #[Right(name: 'foo')]
    public function method1(): void
    {
    }

    #[Right('foo')]
    public function method2(): void
    {
    }
}
