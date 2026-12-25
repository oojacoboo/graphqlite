<?php

namespace TheCodingMachine\GraphQLite\Tests\Middlewares;

use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Middlewares\CostFieldMiddleware;
use TheCodingMachine\GraphQLite\Middlewares\ServiceResolver;
use TheCodingMachine\GraphQLite\Annotations\Cost;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotationInterface;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

class CostFieldMiddlewareTest extends TestCase
{
    public function testIgnoresFieldsWithoutCustomCost(): void
    {
        $descriptor = $this->stubDescriptor([]);

        self::assertSame($descriptor, (new CostFieldMiddleware())->processField($descriptor));
    }

    public function testLeavesAComplexityThatIsSetAlready(): void
    {
        $complexity = static fn (): int => 50;
        $descriptor = $this->stubDescriptor([new Cost()])->withComplexity($complexity);

        $result = (new CostFieldMiddleware())->processField($descriptor);

        self::assertSame($complexity, $result->getComplexity());
        self::assertCount(1, $result->getDescriptionItems());
    }

    #[DataProvider('setsComplexityFunctionProvider')]
    public function testSetsComplexityFunction(int $expectedComplexity, Cost $cost): void
    {
        $complexity = (new CostFieldMiddleware())->processField($this->stubDescriptor([$cost]))->getComplexity();

        self::assertNotNull($complexity);

        $resultComplexity = $complexity(8, [
            'take' => 10,
            'null' => null,
        ]);

        self::assertSame($expectedComplexity, $resultComplexity);
    }

    public static function setsComplexityFunctionProvider(): iterable
    {
        yield 'default 1 + children 8 #1' => [9, new Cost()];
        yield 'default 1 + children 8 #2' => [9, new Cost(defaultMultiplier: 100)];
        yield 'default 1 + children 8 #3' => [9, new Cost(multipliers: ['null'])];
        yield 'default 1 + children 8 #4' => [9, new Cost(multipliers: ['missing'])];

        yield 'set 3 + children 8 #1' => [11, new Cost(complexity: 3)];
        yield 'set 3 + children 8 #2' => [11, new Cost(complexity: 3, defaultMultiplier: 100)];
        yield 'set 3 + children 8 #3' => [11, new Cost(complexity: 3, multipliers: ['null'])];
        yield 'set 3 + children 8 #4' => [11, new Cost(complexity: 3, multipliers: ['missing'])];

        yield 'take 10 * (default 1 + children 8) #1' => [90, new Cost(multipliers: ['take'])];
        yield 'take 10 * (default 1 + children 8) #2' => [90, new Cost(multipliers: ['take'], defaultMultiplier: 100)];
        yield 'take 10 * (default 1 + children 8) #3' => [90, new Cost(multipliers: ['take', 'null'])];
        yield 'take 10 * (default 1 + children 8) #4' => [90, new Cost(multipliers: ['take', 'null'], defaultMultiplier: 100)];

        yield 'take 10 * (set 3 + children 8) #1' => [110, new Cost(complexity: 3, multipliers: ['take'])];
        yield 'take 10 * (set 3 + children 8) #2' => [110, new Cost(complexity: 3, multipliers: ['take'], defaultMultiplier: 100)];
        yield 'take 10 * (set 3 + children 8) #3' => [110, new Cost(complexity: 3, multipliers: ['take', 'null'])];
        yield 'take 10 * (set 3 + children 8) #4' => [110, new Cost(complexity: 3, multipliers: ['take', 'null'], defaultMultiplier: 100)];

        yield 'default multiplier 100 * (default 1 + children 8) #1' => [900, new Cost(multipliers: ['null'], defaultMultiplier: 100)];
        yield 'default multiplier 100 * (default 1 + children 8) #2' => [900, new Cost(multipliers: ['missing'], defaultMultiplier: 100)];
        yield 'default multiplier 100 * (default 1 + children 8) #3' => [900, new Cost(multipliers: ['null', 'missing'], defaultMultiplier: 100)];

    }

    #[DataProvider('addsCostInDescriptionProvider')]
    public function testAddsCostInDescription(string $expectedDescription, Cost $cost): void
    {
        $result = (new CostFieldMiddleware())->processField($this->stubDescriptor([$cost]));

        self::assertSame([$expectedDescription], $result->getDescriptionItems());
    }

    public static function addsCostInDescriptionProvider(): iterable
    {
        yield [
            "Cost: complexity = 1, multipliers = [], defaultMultiplier = null",
            new Cost(),
        ];

        yield [
            "Cost: complexity = 5, multipliers = [take], defaultMultiplier = 500",
            new Cost(complexity: 5, multipliers: ['take'], defaultMultiplier: 500)
        ];

        yield [
            "Cost: complexity = 5, multipliers = [take, null], defaultMultiplier = null",
            new Cost(complexity: 5, multipliers: ['take', 'null'], defaultMultiplier: null)
        ];
    }

    /**
     * @param MiddlewareAnnotationInterface[] $annotations
     */
    private function stubDescriptor(array $annotations): QueryFieldDescriptor
    {
        $resolver = fn () => self::fail('Should not be called.');

        return new QueryFieldDescriptor(
            name: 'foo',
            type: Type::string(),
            resolver: $resolver,
            originalResolver: new ServiceResolver($resolver),
            middlewareAnnotations: new MiddlewareAnnotations($annotations),
        );
    }
}
