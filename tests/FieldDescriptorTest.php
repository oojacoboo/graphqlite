<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use GraphQL\Language\AST\FieldDefinitionNode;
use GraphQL\Language\AST\InputValueDefinitionNode;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\Middlewares\ServiceResolver;
use TheCodingMachine\GraphQLite\Parameters\DefaultValueParameter;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

use function array_keys;
use function preg_grep;
use function sort;

final class FieldDescriptorTest extends TestCase
{
    /** @param non-empty-array<string, mixed> $changed Key: the getter, value: what it returns on the copy */
    #[DataProvider('provideWithers')]
    public function testAWitherReturnsACopyWithOneChange(
        QueryFieldDescriptor|InputFieldDescriptor $descriptor,
        string $wither,
        mixed $value,
        array $changed,
    ): void {
        $before = $this->read($descriptor);

        $copy = $descriptor->{$wither}($value);

        $this->assertNotSame($descriptor, $copy);
        $this->assertSame($before, $this->read($descriptor));
        $this->assertSame([...$before, ...$changed], $this->read($copy));
        foreach ($changed as $getter => $expected) {
            $this->assertNotSame($before[$getter], $expected, $getter);
        }
    }

    /** @return iterable<string, array{QueryFieldDescriptor|InputFieldDescriptor, string, mixed, non-empty-array<string, mixed>}> */
    public static function provideWithers(): iterable
    {
        foreach (self::withers() as [$descriptor, $withers]) {
            foreach ($withers as $wither => [$value, $changed]) {
                yield $descriptor::class . '::' . $wither . '()' => [$descriptor, $wither, $value, $changed];
            }
        }
    }

    public function testEveryWitherIsTested(): void
    {
        foreach (self::withers() as [$descriptor, $withers]) {
            $tested = array_keys($withers);
            sort($tested);

            $this->assertSame($this->methods($descriptor, '/^with/'), $tested);
        }
    }

    /** @return list<array{QueryFieldDescriptor|InputFieldDescriptor, array<string, array{mixed, non-empty-array<string, mixed>}>}> */
    private static function withers(): array
    {
        $resolver = new ServiceResolver(static fn (): string => 'original');
        $attributes = new MiddlewareAnnotations([]);
        $newParameters = ['argument' => new DefaultValueParameter(1)];
        $newResolver = static fn (): string => 'wrapped';
        $newAttributes = new MiddlewareAnnotations([new Logged()]);
        $complexity = static fn (int $childrenComplexity): int => $childrenComplexity + 1;
        $fieldNode = new FieldDefinitionNode([]);
        $inputFieldNode = new InputValueDefinitionNode([]);

        $shared = [
            'withName' => ['renamed', ['getName' => 'renamed']],
            'withType' => [Type::int(), ['getType' => Type::int()]],
            'withParameters' => [$newParameters, ['getParameters' => $newParameters]],
            'withResolver' => [$newResolver, ['getResolver' => $newResolver]],
            'withDescription' => ['New', ['getDescription' => 'New']],
            'withAddedDescriptionItem' => ['Second', ['getDescriptionItems' => ['First', 'Second']]],
            'withMiddlewareAnnotations' => [
                $newAttributes,
                ['getAttributes' => $newAttributes, 'getMiddlewareAnnotations' => $newAttributes],
            ],
        ];

        return [
            [
                new QueryFieldDescriptor(
                    name: 'title',
                    type: Type::string(),
                    resolver: $resolver,
                    originalResolver: $resolver,
                    description: 'Old',
                    middlewareAnnotations: $attributes,
                    descriptionItems: ['First'],
                ),
                [
                    ...$shared,
                    'withDeprecationReason' => ['Gone', ['getDeprecationReason' => 'Gone']],
                    'withComplexity' => [$complexity, ['getComplexity' => $complexity]],
                    'withAstNode' => [$fieldNode, ['getAstNode' => $fieldNode]],
                ],
            ],
            [
                new InputFieldDescriptor(
                    name: 'title',
                    type: Type::string(),
                    resolver: $resolver,
                    originalResolver: $resolver,
                    description: 'Old',
                    middlewareAnnotations: $attributes,
                    descriptionItems: ['First'],
                ),
                [
                    ...$shared,
                    'withHasDefaultValue' => [true, ['hasDefaultValue' => true]],
                    'withDefaultValue' => ['Untitled', ['getDefaultValue' => 'Untitled']],
                    'withUndefinedWhenOmitted' => [true, ['isUndefinedWhenOmitted' => true]],
                    'withAstNode' => [$inputFieldNode, ['getAstNode' => $inputFieldNode]],
                ],
            ],
        ];
    }

    /** @return array<string, mixed> Key: the getter */
    private function read(QueryFieldDescriptor|InputFieldDescriptor $descriptor): array
    {
        $values = [];
        foreach ($this->methods($descriptor, '/^(get|has|is)/') as $getter) {
            $values[$getter] = $descriptor->{$getter}();
        }

        return $values;
    }

    /** @return list<string> In alphabetical order */
    private function methods(QueryFieldDescriptor|InputFieldDescriptor $descriptor, string $pattern): array
    {
        $names = [];
        foreach ((new ReflectionClass($descriptor))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $names[] = $method->getName();
        }
        $names = (array) preg_grep($pattern, $names);
        sort($names);

        return $names;
    }
}
