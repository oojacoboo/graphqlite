<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use ArgumentCountError;
use BadMethodCallException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use TheCodingMachine\GraphQLite\Annotations\FailWith;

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
