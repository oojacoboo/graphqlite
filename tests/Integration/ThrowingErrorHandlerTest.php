<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use Closure;
use ErrorException;
use GraphQL\Error\DebugFlag;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\SimpleCache\CacheInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Context\Context;
use TheCodingMachine\GraphQLite\Mappers\StaticClassListTypeMapperFactory;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperInterface;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\NamedTypeExtension\ContactExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\NamedTypeExtension\ContactSummaryExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Controllers\ProductController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks\TestTypeExtender;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\HandBuilt\Lamp;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\HandBuiltInterface\Vehicle;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\InterfaceType\AnimalExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Listed\Office;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function count;
use function implode;
use function restore_error_handler;
use function set_error_handler;
use function str_contains;

use const DIRECTORY_SEPARATOR;
use const E_USER_DEPRECATED;

/** A worker keeps its schema after a request failed on an exception, such as a notice that the error handler throws. */
final class ThrowingErrorHandlerTest extends TestCase
{
    private const FIXTURES = 'TheCodingMachine\GraphQLite\Tests\Fixtures\\';

    /** @return iterable<string, array{string, string, string, string|array<string, mixed>, 4?: class-string}> The last is a service that fails once */
    public static function schemaProvider(): iterable
    {
        yield 'guard in an extension' => ['ThrowingErrorHandler\Guarded', '{ purse { cash } }', 'Passing an array to #[Security]', 'Access denied.'];
        yield 'guard in an extension of a hand-built type' => ['ThrowingErrorHandler\HandBuilt', '{ lamp { code } }', 'Passing an array to #[Security]', 'Access denied.'];
        yield 'extension of a default type' => ['ChangedInV9\NamedTypeExtension', '{ contact { name email } }', 'making ' . ContactExtension::class, ['contact' => ['name' => 'Kate', 'email' => 'kate@example.com']], ContactExtension::class];
        yield 'extension of a type that is not the default' => ['ChangedInV9\NamedTypeExtension', '{ contactSummary { initial phone } }', 'making ' . ContactSummaryExtension::class, ['contactSummary' => ['initial' => 'K', 'phone' => '555']], ContactSummaryExtension::class];
        yield 'extension of an interface' => ['ThrowingErrorHandler\InterfaceType', '{ animal { name legs } }', 'making ' . AnimalExtension::class, ['animal' => ['name' => 'Rex', 'legs' => 4]], AnimalExtension::class];
        yield 'fields of a decorator' => ['ThrowingErrorHandler\Decorated', '{ order(order: {title: "Tea", note: "Hot"}) }', 'Passing an array to #[UseInputType]', ['order' => 'Tea, Hot']];
    }

    /** @param string|array<string, mixed> $expected The error, or the data */
    #[DataProvider('schemaProvider')]
    public function testLaterRequestsGetTheWholeType(string $fixtures, string $query, string $notice, string|array $expected, string|null $failingService = null): void
    {
        foreach ([true, false] as $devMode) {
            $schema = $this->createSchema($fixtures, $devMode, container: $failingService === null ? null : self::failingContainer($failingService));

            $this->assertRequests($schema, $query, $notice, $expected);
        }
    }

    /** An extension without a type would otherwise be left out from the second request on, with the guard it adds */
    #[TestWith([true])]
    #[TestWith([false])]
    public function testAnExtensionOfAnUnknownTypeIsAlwaysRefused(bool $devMode): void
    {
        $cache = new Psr16Cache(new ArrayAdapter());

        foreach (['cold cache', 'warm cache'] as $message) {
            $schema = $this->createSchema('ThrowingErrorHandler\Misspelled', $devMode, cache: $cache);

            foreach ([1, 2] as $request) {
                $this->assertSame('Unknown type "Walet"', $this->execute($schema, '{ wallet { cash } }'), $message . ', request ' . $request);
            }
        }
    }

    public function testAnExtensionKeepsItsDescription(): void
    {
        $cache = new Psr16Cache(new ArrayAdapter());
        $query = '{ shop { name street opensAt } __type(name: "Shop") { description } }';
        $expected = ['shop' => ['name' => 'Corner', 'street' => 'Main Street', 'opensAt' => 9], '__type' => ['description' => 'Sells things']];
        $notice = 'Passing an array to #[ExtendType]';

        $this->assertRequests($this->createSchema('ThrowingErrorHandler\Described', false, cache: $cache), $query, $notice, $expected);
        // The list of extensions comes from the cache now, so the notice is raised between two of them
        $this->assertRequests($this->createSchema('ThrowingErrorHandler\Described', false, cache: $cache), $query, $notice, $expected);
    }

    public function testLaterRequestsGetADecoratedInputType(): void
    {
        $notice = 'decorating OrderInput';
        $decorate = static function (InputObjectType $type): void {
            $type->description = 'decorated';
        };

        $this->assertRequests(
            $this->createSchema('ThrowingErrorHandler\Decorated', false, $this->failsOnce('OrderInput', $notice, $decorate)),
            '{ __type(name: "OrderInput") { description } }',
            $notice,
            ['__type' => ['description' => 'decorated']],
        );
        $this->assertRequests(
            $this->createSchema('ThrowingErrorHandler\Decorated', false, $this->failsOnce('OrderInput', $notice, $decorate)),
            '{ __type(name: "Query") { fields { args { type { ofType { description } } } } } }',
            $notice,
            ['__type' => ['fields' => [['args' => [['type' => ['ofType' => ['description' => 'decorated']]]]]]]],
        );
    }

    /** A union has no name to look up until the fields that return it are built, which an exception can stop */
    public function testLaterRequestsFindAUnionByItsName(): void
    {
        $this->assertRequests(
            $this->createSchema('Integration', false, container: self::failingContainer(ProductController::class)),
            'fragment product on UnionProductSpecialProduct { ... on SpecialProduct { name } } { getProduct { ...product } }',
            'making ' . ProductController::class,
            ['getProduct' => ['name' => 'Special box']],
        );
    }

    /**
     * @param string $target The class or name for which the first extension or decoration fails
     * @param string $fails The query whose request fails first
     * @param list<string> $notices
     * @param string|array<string, mixed> $expected The answer to $query
     */
    #[DataProvider('failedExtensionProvider')]
    public function testAFailedExtensionIsNotAddedTwice(string $fixtures, string $target, string $fails, string $query, array $notices, string|array $expected): void
    {
        $schema = $this->createSchema($fixtures, false, $this->failsOnce($target, $notices[0]));

        $raised = [];
        $answers = [];
        self::throwNotices();
        try {
            foreach ([$fails, $query, $query, $query] as $request) {
                try {
                    $answers[] = $this->execute($schema, $request);
                } catch (ErrorException $e) {
                    $raised[] = $e->getMessage();
                }
            }
        } finally {
            Deprecation::forget();
            restore_error_handler();
        }

        $this->assertCount(count($notices), $raised, implode("\n", $raised));
        foreach ($notices as $position => $notice) {
            $this->assertStringContainsString($notice, $raised[$position]);
        }
        $this->assertSame([$expected, $expected], $answers);
    }

    /** @return iterable<string, array{string, string, string, string, list<string>, string|array<string, mixed>}> */
    public static function failedExtensionProvider(): iterable
    {
        $order = '{ order(order: {title: "Tea", note: "Hot"}) }';
        foreach ([$order, '{ __type(name: "OrderInput") { name } }'] as $fails) {
            yield 'decorator, ' . $fails => ['ThrowingErrorHandler\Decorated', 'OrderInput', $fails, $order, ['decorating OrderInput', 'Passing an array to #[UseInputType]'], ['order' => 'Tea, Hot']];
        }
        $lamp = '{ lamp { code } }';
        foreach ([$lamp, '{ __type(name: "Lamp") { name } }'] as $fails) {
            yield 'hand-built type, ' . $fails => ['ThrowingErrorHandler\HandBuilt', Lamp::class, $fails, $lamp, ['extending Lamp', 'Passing an array to #[Security]'], 'Access denied.'];
        }
    }

    /** The type mapper of another list of classes is only asked for them when the first request looks for child classes */
    #[TestWith([true])]
    #[TestWith([false])]
    public function testTheGuardOfAChildClassIsKept(bool $devMode): void
    {
        $schema = $this->createSchema('ThrowingErrorHandler\ClassTree', $devMode, listedClasses: [Office::class]);
        $notice = 'Passing an array to #[Type]';
        $refused = 'You need to be logged to access this field';

        $this->assertRequests($schema, '{ account { balance } }', $notice, $refused);
        $this->assertSame($refused, $this->execute($schema, '{ account { ... on SavingsAccount { balance } } }'));
    }

    #[TestWith(['getInterfaces'])]
    #[TestWith(['implementsInterface'])]
    public function testLaterRequestsGetTheInterfacesOfAType(string $method): void
    {
        $vehicle = new MutableInterfaceType(['name' => 'Vehicle', 'fields' => ['name' => Type::string()]], Vehicle::class);
        $typeMapper = $this->createStub(TypeMapperInterface::class);
        $typeMapper->method('getSupportedClasses')->willReturn([Vehicle::class]);
        $failed = false;
        $typeMapper->method('mapClassToType')->willReturnCallback(static function (string $className) use ($vehicle, &$failed): MutableInterfaceType|null {
            if ($className !== Vehicle::class) {
                return null;
            }
            if (! $failed) {
                $failed = true;

                throw new ErrorException('mapping Vehicle');
            }

            return $vehicle;
        });
        $typeMapper->method('mapNameToType')->willReturnCallback(static fn (string $name): MutableInterfaceType|null => $name === 'Vehicle' ? $vehicle : null);

        $schema = $this->createSchema('ThrowingErrorHandler\HandBuiltInterface', false, $typeMapper);
        $bicycle = $schema->getType('Bicycle');
        $this->assertInstanceOf(MutableObjectType::class, $bicycle);

        try {
            $bicycle->{$method}($vehicle);
            $this->fail('Vehicle was mapped.');
        } catch (ErrorException $e) {
            $this->assertSame('mapping Vehicle', $e->getMessage());
        }

        $this->assertTrue($bicycle->implementsInterface($vehicle));
        $this->assertSame([$vehicle], $bicycle->getInterfaces());
        $this->assertSame(['bicycle' => ['name' => 'Tandem']], $this->execute($schema, '{ bicycle { ... on Vehicle { name } } }'));
    }

    public function testLaterRequestsGetThePossibleTypesOfAnInterface(): void
    {
        $this->assertRequests(
            $this->createSchema('ThrowingErrorHandler\Implementations', false),
            '{ __type(name: "Readable") { possibleTypes { name } } }',
            'Passing an array to #[Right]',
            ['__type' => ['possibleTypes' => [['name' => 'Novel']]]],
        );
    }

    /**
     * A type mapper that throws the first time it extends or decorates a type
     *
     * @param string $target A class or the name of a type
     * @param (Closure(InputObjectType): void)|null $change What it does from then on
     */
    private function failsOnce(string $target, string $message, Closure|null $change = null): TestTypeExtender
    {
        $failed = false;

        return new TestTypeExtender(static function (string $classOrName, Type $type) use ($target, $message, $change, &$failed): void {
            if ($classOrName !== $target) {
                return;
            }
            if (! $failed) {
                $failed = true;

                throw new ErrorException($message);
            }
            if ($change === null) {
                return;
            }

            $change($type);
        });
    }

    /** @param class-string $service What the container fails to make the first time */
    private static function failingContainer(string $service): ContainerInterface
    {
        return new class (new AutowiringContainer(), $service) implements ContainerInterface {
            private bool $failed = false;

            public function __construct(private readonly ContainerInterface $container, private readonly string $service)
            {
            }

            public function get(string $id): mixed
            {
                if ($id === $this->service && ! $this->failed) {
                    $this->failed = true;

                    throw new ErrorException('making ' . $id);
                }

                return $this->container->get($id);
            }

            public function has(string $id): bool
            {
                return $this->container->has($id);
            }
        };
    }

    private static function throwNotices(): void
    {
        set_error_handler(
            static fn (int $level, string $message, string $file): bool => str_contains($file, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR)
                || throw new ErrorException($message),
            E_USER_DEPRECATED,
        );
        Deprecation::forget();
    }

    /** @param string|array<string, mixed> $expected */
    private function assertRequests(Schema $schema, string $query, string $notice, string|array $expected): void
    {
        self::throwNotices();

        try {
            try {
                $this->execute($schema, $query);
                $this->fail('Expected the notice.');
            } catch (ErrorException $e) {
                $this->assertStringContainsString($notice, $e->getMessage());
            }

            foreach (['second', 'third'] as $request) {
                $this->assertSame($expected, $this->execute($schema, $query), $request);
            }
        } finally {
            Deprecation::forget();
            restore_error_handler();
        }
    }

    /** @return string|array<string, mixed> */
    private function execute(Schema $schema, string $query): string|array
    {
        $result = GraphQL::executeQuery($schema, $query, null, new Context());
        $previous = $result->errors === [] ? null : $result->errors[0]->getPrevious();
        if ($previous instanceof ErrorException) {
            throw $previous;
        }

        return $result->errors === [] ? $result->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS)['data'] : $result->errors[0]->getMessage();
    }

    /** @param list<class-string> $listedClasses The classes of a type mapper of their own */
    private function createSchema(
        string $fixtures,
        bool $devMode,
        TypeMapperInterface|null $typeMapper = null,
        CacheInterface|null $cache = null,
        array $listedClasses = [],
        ContainerInterface|null $container = null,
    ): Schema
    {
        $string = ['type' => Type::string(), 'resolve' => static fn (): string => 'unguarded'];
        $factory = (new SchemaFactory($cache ?? new Psr16Cache(new ArrayAdapter()), $container ?? new AutowiringContainer()))
            ->devMode($devMode)
            ->addNamespace(self::FIXTURES . $fixtures)
            ->setAuthenticationService(new VoidAuthenticationService())
            ->addTypeMapper(new StaticTypeMapper([Lamp::class => new ObjectType(['name' => 'Lamp', 'fields' => ['code' => $string]])]));
        if ($typeMapper !== null) {
            $factory->addTypeMapper($typeMapper);
        }
        if ($listedClasses !== []) {
            $factory->addTypeMapperFactory(new StaticClassListTypeMapperFactory($listedClasses));
        }

        return $factory->createSchema();
    }
}
