<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Attributes;

use ArgumentCountError;
use BadMethodCallException;
use PHPUnit\Framework\Attributes\TestWith;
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

    #[TestWith([null])]
    #[TestWith(['none'])]
    public function testAValueInAnArrayIsRefused(mixed $value): void
    {
        foreach ([static fn () => new FailWith(['value' => $value]), static fn () => new FailWith(value: ['value' => $value])] as $create) {
            try {
                $create();
                $this->fail('Expected an exception.');
            } catch (BadMethodCallException $exception) {
                $this->assertSame('#[FailWith] takes the value itself: write #[FailWith(null)], not #[FailWith([\'value\' => null])].', $exception->getMessage());
            }
        }
    }

    /** The array of version 8 came before the value; without a check PHP drops the value and the array is the answer */
    #[TestWith([null])]
    #[TestWith(['fallback'])]
    public function testAValueAfterAnArrayIsRefused(mixed $value): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('#[FailWith] takes the value itself: write #[FailWith(null)]');
        new FailWith([], $value);
    }

    public function testAnArrayIsAValue(): void
    {
        $this->assertSame([], (new FailWith([]))->getValue());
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
