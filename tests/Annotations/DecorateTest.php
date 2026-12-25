<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use ArgumentCountError;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use TheCodingMachine\GraphQLite\Annotations\Decorate;

class DecorateTest extends TestCase
{
    public function testAnInputTypeIsRequired(): void
    {
        $this->expectException(ArgumentCountError::class);
        new Decorate();
    }

    public function testPhp8Annotation(): void
    {
        $method = new ReflectionMethod(self::class, 'method1');
        $attribute = $method->getAttributes()[0]->newInstance();
        $this->assertSame('foobar', $attribute->getInputTypeName());
    }

    #[Decorate('foobar')]
    public function method1(): void
    {
    }
}
