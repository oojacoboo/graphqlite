<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Mappers;

use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Exceptions\UncalledMethodException;
use TheCodingMachine\GraphQLite\Mappers\CompositeTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\TypeExtenderInterface;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperInterface;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks\MockResolvableInputObjectType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks\TestTypeExtender;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject2;
use TheCodingMachine\GraphQLite\Types\MutableInterface;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputInterface;

use function array_map;

/** Maps nothing */
class PlainTypeMapper implements TypeMapperInterface
{
    public function getSupportedClasses(): array
    {
        return [];
    }

    public function mapClassToType(string $className): null
    {
        return null;
    }

    public function mapClassToInputType(string $className): null
    {
        return null;
    }

    public function mapNameToType(string $typeName): null
    {
        return null;
    }
}

final class CompositeTypeMapperTest extends TestCase
{
    private function compose(TypeMapperInterface ...$typeMappers): CompositeTypeMapper
    {
        $composite = new CompositeTypeMapper();
        foreach ($typeMappers as $typeMapper) {
            $composite->addTypeMapper($typeMapper);
        }

        return $composite;
    }

    private function objectType(string $name): MutableObjectType
    {
        return new MutableObjectType(['name' => $name, 'fields' => ['test' => Type::string()]]);
    }

    private function inputType(string $name): MockResolvableInputObjectType
    {
        return new MockResolvableInputObjectType(['name' => $name, 'fields' => ['test' => Type::string()]]);
    }

    /** Adds a field with this name to every type, and one decorator to every input type */
    private function extender(string $fieldName): TestTypeExtender
    {
        return new TestTypeExtender(static function (string $target, MutableInterface|ResolvableMutableInputInterface $type) use ($fieldName): void {
            if ($type instanceof MutableInterface) {
                $type->addFields(static fn (): array => [$fieldName => Type::int()]);
            } else {
                $type->decorate(static fn (): string => $fieldName);
            }
        });
    }

    public function testTheFirstMapperWins(): void
    {
        $composite = $this->compose(
            new StaticTypeMapper([TestObject::class => $first = $this->objectType('First')], [TestObject::class => $firstInput = $this->inputType('FirstInput')]),
            new StaticTypeMapper([TestObject::class => $this->objectType('Second')], [TestObject::class => $this->inputType('SecondInput')]),
            new StaticTypeMapper([TestObject2::class => $third = $this->objectType('Third')], notMappedTypes: [$this->objectType('First')]),
        );

        $this->assertSame($first, $composite->mapClassToType(TestObject::class));
        $this->assertSame($firstInput, $composite->mapClassToInputType(TestObject::class));
        $this->assertSame($first, $composite->mapNameToType('First'));
        $this->assertSame($third, $composite->mapClassToType(TestObject2::class));
        $this->assertSame($third, $composite->mapNameToType('Third'));
        $this->assertEqualsCanonicalizing([TestObject::class, TestObject2::class], $composite->getSupportedClasses());
    }

    public function testOnlyAnOutputTypeIsExtendable(): void
    {
        $composite = $this->compose(
            new StaticTypeMapper(inputTypes: [TestObject::class => $this->inputType('FirstInput')]),
            $this->compose(new StaticTypeMapper(notMappedTypes: [$this->objectType('First')])),
        );

        $this->assertTrue($composite->isExtendable('First'));
        $this->assertFalse($composite->isExtendable('FirstInput'));
        $this->assertFalse($composite->isExtendable('Second'));
    }

    public function testNothingFound(): void
    {
        foreach ([$this->compose(), $this->compose(new StaticTypeMapper())] as $composite) {
            $this->assertSame([], $composite->getSupportedClasses());
            $this->assertNull($composite->mapClassToType(TestObject::class));
            $this->assertNull($composite->mapClassToInputType(TestObject::class));
            $this->assertNull($composite->mapNameToType('TestObject'));
        }
    }

    public function testEveryMapperExtendsAType(): void
    {
        $composite = $this->compose($this->extender('second'), new StaticTypeMapper(), $this->extender('third'));

        foreach (['extendTypeForClass', 'extendTypeForName'] as $method) {
            $type = $this->objectType('TestObject');
            $composite->{$method}(TestObject::class, $type);
            $type->freeze();

            $this->assertSame(['test', 'second', 'third'], $type->getFieldNames(), $method);
        }

        $inputType = $this->inputType('TestObjectInput');
        $composite->decorateInputTypeForName('TestObjectInput', $inputType);

        $this->assertSame(['second', 'third'], array_map(static fn (callable $decorator): string => $decorator(), $inputType->getDecorators()));
    }

    public function testAMapperThatExtendsOrDecoratesWithoutTypeExtenderInterfaceIsRefused(): void
    {
        $typeMappers = [
            'extendTypeForClass' => new class extends PlainTypeMapper {
                public function extendTypeForClass(string $className, MutableInterface $type): void
                {
                }
            },
            'extendTypeForName' => new class extends PlainTypeMapper {
                public function extendTypeForName(string $typeName, MutableInterface $type): void
                {
                }
            },
            'decorateInputTypeForName' => new class extends PlainTypeMapper {
                public function decorateInputTypeForName(string $typeName, ResolvableMutableInputInterface $type): void
                {
                }
            },
        ];

        $composite = new CompositeTypeMapper();
        foreach ($typeMappers as $method => $typeMapper) {
            try {
                $composite->addTypeMapper($typeMapper);
                $this->fail($method . '() was accepted');
            } catch (UncalledMethodException $e) {
                $this->assertStringContainsString('::' . $method . '() is not called in GraphQLite 9. ', $e->getMessage());
                $this->assertStringContainsString('Implement ' . TypeExtenderInterface::class . ' in the type mapper.', $e->getMessage());
            }
        }

        $composite->addTypeMapper(new PlainTypeMapper());
        $this->assertSame([], $composite->getSupportedClasses());
    }
}
