<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use Closure;
use GraphQL\Error\UserError;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\AggregateControllerQueryProvider;
use TheCodingMachine\GraphQLite\AggregateQueryProvider;
use TheCodingMachine\GraphQLite\Attributes\Mutation;
use TheCodingMachine\GraphQLite\Exceptions\UncalledMethodException;
use TheCodingMachine\GraphQLite\FactoryContext;
use TheCodingMachine\GraphQLite\FieldsBuilder;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\TypeExtenderInterface;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperInterface;
use TheCodingMachine\GraphQLite\NamingStrategy;
use TheCodingMachine\GraphQLite\Operation;
use TheCodingMachine\GraphQLite\QueryProviderFactoryInterface;
use TheCodingMachine\GraphQLite\QueryProviderInterface;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks\CapturingTypeMapperFactory;
use TheCodingMachine\GraphQLite\TypeRegistry;
use TheCodingMachine\GraphQLite\Types\MutableInterface;

use function array_diff_key;
use function array_keys;
use function array_map;

final class OrderController
{
    #[Mutation]
    public function placeOrder(): string
    {
        return 'placed';
    }

    #[Mutation]
    public function purgeOrders(): string
    {
        return 'purged';
    }
}

/** Written for GraphQLite 8, where this hid the field */
class HidingProvider extends AggregateControllerQueryProvider
{
    /** @return array<string, FieldDefinition> */
    public function getMutations(): array
    {
        return array_diff_key(parent::getMutations(), ['purgeOrders' => true]);
    }
}

final class ChildOfHidingProvider extends HidingProvider
{
}

final class HidingFieldsBuilder extends FieldsBuilder
{
    /** @return array<string, FieldDefinition> */
    public function getMutations(object $controller): array
    {
        return array_diff_key(parent::getMutations($controller), ['purgeOrders' => true]);
    }
}

/** Supports both versions */
class ProviderForBothVersions extends AggregateControllerQueryProvider
{
    /** @return array<string, FieldDefinition> */
    public function getFields(Operation $operation): array
    {
        return array_diff_key(parent::getFields($operation), ['purgeOrders' => true]);
    }

    /** @return array<string, FieldDefinition> */
    public function getMutations(): array
    {
        return $this->getFields(Operation::Mutation);
    }
}

/** Written for GraphQLite 8, where this hid one more field */
final class ChildOfProviderForBothVersions extends ProviderForBothVersions
{
    /** @return array<string, FieldDefinition> */
    public function getMutations(): array
    {
        return array_diff_key(parent::getMutations(), ['placeOrder' => true]);
    }
}

/** Supports both versions */
class FieldsBuilderForBothVersions extends FieldsBuilder
{
    /** @return array<string, FieldDefinition> */
    public function getOperations(object $controller, Operation $operation): array
    {
        return array_diff_key(parent::getOperations($controller, $operation), ['purgeOrders' => true]);
    }

    /** @return array<string, FieldDefinition> */
    public function getMutations(object $controller): array
    {
        return $this->getOperations($controller, Operation::Mutation);
    }
}

/** Written for GraphQLite 8, where this hid one more field */
final class ChildOfFieldsBuilderForBothVersions extends FieldsBuilderForBothVersions
{
    /** @return array<string, FieldDefinition> */
    public function getMutations(object $controller): array
    {
        return array_diff_key(parent::getMutations($controller), ['placeOrder' => true]);
    }
}

class PlainProvider implements QueryProviderInterface
{
    /** @return array<string, FieldDefinition> */
    public function getFields(Operation $operation): array
    {
        return [];
    }
}

final class ProviderBelowAnother extends PlainProvider
{
    /** @return array<string, FieldDefinition> */
    public function getSubscriptions(): array
    {
        return [];
    }
}

abstract class ProviderWithMethods implements QueryProviderInterface
{
    /** @return array<FieldDefinition> */
    public function getFields(Operation $operation): array
    {
        return $operation === Operation::Mutation ? $this->getMutations() : [];
    }

    /** @return array<FieldDefinition> */
    abstract public function getMutations(): array;
}

final class ProviderCalledByItsParent extends ProviderWithMethods
{
    /** @return array<FieldDefinition> */
    public function getMutations(): array
    {
        return [new FieldDefinition(['name' => 'placeOrder', 'type' => Type::string(), 'resolve' => static fn (): string => 'placed'])];
    }
}

abstract class ProviderWithProtectedMethod implements QueryProviderInterface
{
    /** @return array<FieldDefinition> */
    public function getFields(Operation $operation): array
    {
        return $operation === Operation::Mutation ? $this->getMutations() : [];
    }

    /** @return array<FieldDefinition> */
    protected function getMutations(): array
    {
        return [];
    }
}

final class ProviderWithProtectedOverride extends ProviderWithProtectedMethod
{
    /** @return array<FieldDefinition> */
    protected function getMutations(): array
    {
        return [new FieldDefinition(['name' => 'placeOrder', 'type' => Type::string(), 'resolve' => static fn (): string => 'placed'])];
    }
}

/** Asks another provider */
final class WrappingProvider implements QueryProviderInterface
{
    public function __construct(private readonly QueryProviderInterface $queryProvider)
    {
    }

    /** @return array<FieldDefinition> */
    public function getFields(Operation $operation): array
    {
        return $this->queryProvider->getFields($operation);
    }
}

/** Written for GraphQLite 8, where this replaced the field with a guarded one */
final class GuardingTypeMapper implements TypeMapperInterface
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

    public function extendTypeForClass(string $className, MutableInterface $type): void
    {
        $type->addFields(static fn (): array => ['price' => new FieldDefinition([
            'name' => 'price',
            'type' => Type::string(),
            'resolve' => static fn (): never => throw new UserError('Log in first'),
        ])]);
    }
}

/** A method of GraphQLite 8 that may hide or guard a field is refused where GraphQLite 9 does not call it. */
final class UncalledMethodsTest extends TestCase
{
    /** @param Closure(FactoryContext): QueryProviderInterface $create */
    private function createSchema(Closure $create): Schema
    {
        return (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new BasicAutoWiringContainer(new EmptyContainer())))
            ->addTypeMapper(new StaticTypeMapper())
            ->addQueryProviderFactory(new class ($create) implements QueryProviderFactoryInterface {
                /** @param Closure(FactoryContext): QueryProviderInterface $create */
                public function __construct(private readonly Closure $create)
                {
                }

                public function create(FactoryContext $context): QueryProviderInterface
                {
                    return ($this->create)($context);
                }
            })
            ->createSchema();
    }

    /** @param class-string<AggregateControllerQueryProvider> $className */
    private static function controllerProvider(string $className, FactoryContext $context, FieldsBuilder|null $fieldsBuilder = null): QueryProviderInterface
    {
        return new $className([OrderController::class], $fieldsBuilder ?? $context->fieldsBuilder, $context->container);
    }

    /**
     * Builds a subclass with the arguments of the FieldsBuilder of the schema
     *
     * @param class-string<FieldsBuilder> $className
     */
    private static function fieldsBuilder(string $className, FactoryContext $context): FieldsBuilder
    {
        $arguments = array_map(
            static fn (string $name): mixed => (new ReflectionProperty(FieldsBuilder::class, $name))->getValue($context->fieldsBuilder),
            array_map(static fn (ReflectionParameter $parameter): string => $parameter->getName(), (new ReflectionMethod(FieldsBuilder::class, '__construct'))->getParameters()),
        );

        return new $className(...$arguments);
    }

    /** @return iterable<string, array{Closure(FactoryContext): QueryProviderInterface, string}> */
    public static function refusedProvider(): iterable
    {
        $getMutations = HidingProvider::class . '::getMutations() is not called in GraphQLite 9. What it adds, changes or removes would be ignored. Implement getFields(Operation $operation) instead.';

        yield 'subclass of the controller provider' => [
            static fn (FactoryContext $context): QueryProviderInterface => self::controllerProvider(HidingProvider::class, $context),
            $getMutations,
        ];
        yield 'inherited method' => [
            static fn (FactoryContext $context): QueryProviderInterface => self::controllerProvider(ChildOfHidingProvider::class, $context),
            $getMutations,
        ];
        yield 'in an aggregate' => [
            static fn (FactoryContext $context): QueryProviderInterface => new AggregateQueryProvider([self::controllerProvider(HidingProvider::class, $context)]),
            $getMutations,
        ];
        yield 'in a provider of the application' => [
            static fn (FactoryContext $context): QueryProviderInterface => new WrappingProvider(self::controllerProvider(HidingProvider::class, $context)),
            $getMutations,
        ];
        yield 'subclass of a provider of the application' => [
            static fn (): QueryProviderInterface => new ProviderBelowAnother(),
            ProviderBelowAnother::class . '::getSubscriptions() is not called in GraphQLite 9. What it adds, changes or removes would be ignored. Implement getFields(Operation $operation) instead.',
        ];
        yield 'subclass of FieldsBuilder' => [
            static fn (FactoryContext $context): QueryProviderInterface => self::controllerProvider(
                AggregateControllerQueryProvider::class,
                $context,
                self::fieldsBuilder(HidingFieldsBuilder::class, $context),
            ),
            HidingFieldsBuilder::class . '::getMutations() is not called in GraphQLite 9. What it adds, changes or removes would be ignored. Implement getOperations(object $controller, Operation $operation) instead.',
        ];
        yield 'subclass of a provider for both versions' => [
            static fn (FactoryContext $context): QueryProviderInterface => self::controllerProvider(ChildOfProviderForBothVersions::class, $context),
            ChildOfProviderForBothVersions::class . '::getMutations() is not called in GraphQLite 9.',
        ];
        yield 'subclass of a FieldsBuilder for both versions' => [
            static fn (FactoryContext $context): QueryProviderInterface => self::controllerProvider(
                AggregateControllerQueryProvider::class,
                $context,
                self::fieldsBuilder(ChildOfFieldsBuilderForBothVersions::class, $context),
            ),
            ChildOfFieldsBuilderForBothVersions::class . '::getMutations() is not called in GraphQLite 9.',
        ];
    }

    /** @param Closure(FactoryContext): QueryProviderInterface $create */
    #[DataProvider('refusedProvider')]
    public function testRefused(Closure $create, string $message): void
    {
        $this->expectException(UncalledMethodException::class);
        $this->expectExceptionMessage($message);
        $this->createSchema($create);
    }

    public function testRefusedWhenAddedToTheFactory(): void
    {
        $factory = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new EmptyContainer()))
            ->addTypeMapper(new StaticTypeMapper())
            ->addQueryProvider(new ProviderBelowAnother());

        $this->expectException(UncalledMethodException::class);
        $factory->createSchema();
    }

    public function testRefusedInASchemaBuiltByHand(): void
    {
        $context = null;
        $this->createSchema(static function (FactoryContext $given) use (&$context): QueryProviderInterface {
            $context = $given;

            return new PlainProvider();
        });
        $this->assertInstanceOf(FactoryContext::class, $context);

        $this->expectException(UncalledMethodException::class);
        new Schema(new ProviderBelowAnother(), $context->recursiveTypeMapper, $context->typeResolver, $context->rootTypeMapper);
    }

    /** @return iterable<string, array{Closure(FactoryContext): QueryProviderInterface}> */
    public static function acceptedProvider(): iterable
    {
        yield 'provider for both versions' => [
            static fn (FactoryContext $context): QueryProviderInterface => self::controllerProvider(ProviderForBothVersions::class, $context),
        ];
        yield 'FieldsBuilder for both versions' => [
            static fn (FactoryContext $context): QueryProviderInterface => self::controllerProvider(
                AggregateControllerQueryProvider::class,
                $context,
                self::fieldsBuilder(FieldsBuilderForBothVersions::class, $context),
            ),
        ];
        yield 'method that getFields() of a parent class calls' => [static fn (): QueryProviderInterface => new ProviderCalledByItsParent()];
        yield 'protected method' => [static fn (): QueryProviderInterface => new ProviderWithProtectedOverride()];
    }

    /** @param Closure(FactoryContext): QueryProviderInterface $create */
    #[DataProvider('acceptedProvider')]
    public function testAccepted(Closure $create): void
    {
        $schema = $this->createSchema($create);

        $this->assertSame(['placeOrder'], array_keys($schema->getMutationType()?->getFields() ?? []));
        $this->assertSame(['data' => ['placeOrder' => 'placed']], GraphQL::executeQuery($schema, 'mutation { placeOrder }')->toArray());
    }

    /** @return iterable<string, array{Closure(SchemaFactory): SchemaFactory}> */
    public static function typeMapperProvider(): iterable
    {
        yield 'type mapper' => [static fn (SchemaFactory $factory): SchemaFactory => $factory->addTypeMapper(new GuardingTypeMapper())];
        yield 'type mapper factory' => [
            static fn (SchemaFactory $factory): SchemaFactory => $factory->addTypeMapperFactory(new CapturingTypeMapperFactory(new GuardingTypeMapper())),
        ];
    }

    /** @param Closure(SchemaFactory): SchemaFactory $addTypeMapper */
    #[DataProvider('typeMapperProvider')]
    public function testTypeMapperWithoutTypeExtenderInterfaceIsRefused(Closure $addTypeMapper): void
    {
        $factory = $addTypeMapper(new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new EmptyContainer()))
            ->addQueryProvider(new PlainProvider());

        $this->expectException(UncalledMethodException::class);
        $this->expectExceptionMessage(
            GuardingTypeMapper::class . '::extendTypeForClass() is not called in GraphQLite 9. What it adds to a type would be ignored. Implement ' . TypeExtenderInterface::class . ' in the type mapper.',
        );
        $factory->createSchema();
    }

    public function testTypeMapperOfARecursiveTypeMapperBuiltByHandIsRefused(): void
    {
        $this->expectException(UncalledMethodException::class);
        new RecursiveTypeMapper(new GuardingTypeMapper(), new NamingStrategy(), null, new TypeRegistry());
    }
}
