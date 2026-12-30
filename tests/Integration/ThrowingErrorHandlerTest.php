<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use ErrorException;
use GraphQL\Error\DebugFlag;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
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
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\TwoNamedTypeExtensions\EmailExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\TwoNamedTypeExtensions\PhoneExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\HandBuilt\Lamp;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\HandBuiltInterface\Vehicle;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Listed\Office;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function count;
use function implode;
use function restore_error_handler;
use function set_error_handler;
use function str_contains;
use function strstr;

use const DIRECTORY_SEPARATOR;
use const E_USER_DEPRECATED;

/** A worker keeps its schema after a request failed on a notice, because the error handler throws. */
final class ThrowingErrorHandlerTest extends TestCase
{
    private const FIXTURES = 'TheCodingMachine\GraphQLite\Tests\Fixtures\\';

    /** @return iterable<string, array{string, string, string, string|array<string, mixed>}> */
    public static function schemaProvider(): iterable
    {
        yield 'guard in an extension' => ['ThrowingErrorHandler\Guarded', '{ purse { cash } }', 'Passing an array to #[Security]', 'Access denied.'];
        yield 'guard in an extension of a hand-built type' => ['ThrowingErrorHandler\HandBuilt', '{ lamp { code } }', 'Passing an array to #[Security]', 'Access denied.'];
        yield 'extension of a type by its class' => ['ChangedInV9\NamedTypeExtension', '{ contact { name email } }', 'extends type "ContactSummary" by name', ['contact' => ['name' => 'Kate', 'email' => 'kate@example.com']]];
        yield 'extension of a type by its name' => ['ChangedInV9\NamedTypeExtension', '{ contactSummary { initial phone } }', 'extends type "ContactSummary" by name', ['contactSummary' => ['initial' => 'K', 'phone' => '555']]];
        yield 'extension of an interface' => ['ThrowingErrorHandler\InterfaceType', '{ animal { name legs } }', 'extends type "DogSummary" by name', ['animal' => ['name' => 'Rex', 'legs' => 4]]];
        yield 'fields of a decorator' => ['ThrowingErrorHandler\Decorated', '{ order(order: {title: "Tea", note: "Hot"}) }', 'Passing an array to #[UseInputType]', ['order' => 'Tea, Hot']];
    }

    /** @param string|array<string, mixed> $expected The error, or the data */
    #[DataProvider('schemaProvider')]
    public function testLaterRequestsGetTheWholeType(string $fixtures, string $query, string $notice, string|array $expected): void
    {
        foreach ([true, false] as $devMode) {
            $schema = $this->createSchema($fixtures, $devMode);

            $this->assertRequests($schema, $query, $notice, $expected);
        }
    }

    /** The first one stops the pass over the files, which has to come to the second one in the next request */
    #[TestWith([true])]
    #[TestWith([false])]
    public function testEachExtensionByNameRaisesItsNotice(bool $devMode): void
    {
        $schema = $this->createSchema('ChangedInV9\TwoNamedTypeExtensions', $devMode);
        $query = '{ person { name } personSummary { initial email phone } }';
        $extending = [];

        self::throwNotices();
        try {
            foreach (['first', 'second'] as $request) {
                try {
                    $this->execute($schema, $query);
                    $this->fail('Expected a notice in the ' . $request . ' request.');
                } catch (ErrorException $e) {
                    $this->assertStringContainsString('extends type "PersonSummary" by name', $e->getMessage());
                    $extending[] = strstr($e->getMessage(), ' ', true);
                }
            }

            $this->assertEqualsCanonicalizing([EmailExtension::class, PhoneExtension::class], $extending);
            $this->assertSame(['person' => ['name' => 'Kate'], 'personSummary' => ['initial' => 'K', 'email' => 'kate@example.com', 'phone' => '555']], $this->execute($schema, $query));
        } finally {
            Deprecation::forget();
            restore_error_handler();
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
        $typeMapper = $this->createStub(TypeMapperInterface::class);
        $typeMapper->method('getSupportedClasses')->willReturn([]);
        $typeMapper->method('canDecorateInputTypeForName')->willReturnCallback(static fn (string $name): bool => $name === 'OrderInput');
        $typeMapper->method('decorateInputTypeForName')->willReturnCallback(static function (string $name, InputObjectType $type): void {
            $type->description = 'decorated';
        });
        $notice = 'extends or decorates types without implementing';

        $this->assertRequests(
            $this->createSchema('ThrowingErrorHandler\Decorated', false, $typeMapper),
            '{ __type(name: "OrderInput") { description } }',
            $notice,
            ['__type' => ['description' => 'decorated']],
        );
        $this->assertRequests(
            $this->createSchema('ThrowingErrorHandler\Decorated', false, $typeMapper),
            '{ __type(name: "Query") { fields { args { type { ofType { description } } } } } }',
            $notice,
            ['__type' => ['fields' => [['args' => [['type' => ['ofType' => ['description' => 'decorated']]]]]]]],
        );
    }

    /** A union has no name to look up until the fields that return it are built, which a notice can stop */
    public function testLaterRequestsFindAUnionByItsName(): void
    {
        $schema = $this->createSchema('Integration', false);
        $query = 'fragment product on UnionProductSpecialProduct { ... on SpecialProduct { name } } { getProduct { ...product } }';
        $raised = [];
        $answer = null;

        self::throwNotices();
        try {
            // Each notice fails one request, and the fixtures use every attribute under its old name
            while ($answer === null && count($raised) < 40) {
                try {
                    $answer = $this->execute($schema, $query);
                } catch (ErrorException $e) {
                    $raised[] = $e->getMessage();
                }
            }
        } finally {
            Deprecation::forget();
            restore_error_handler();
        }

        $this->assertNotSame([], $raised);
        $this->assertSame(['getProduct' => ['name' => 'Special box']], $answer);
    }

    /**
     * @param string $fails The query whose request fails first
     * @param list<string> $notices
     * @param string|array<string, mixed> $expected The answer to $query
     */
    #[DataProvider('failedExtensionProvider')]
    public function testAFailedExtensionIsNotAddedTwice(string $fixtures, string $fails, string $query, array $notices, string|array $expected): void
    {
        $typeMapper = $this->createStub(TypeMapperInterface::class);
        $typeMapper->method('getSupportedClasses')->willReturn([]);
        $typeMapper->method('canDecorateInputTypeForName')->willReturnCallback(static fn (string $name): bool => $name === 'OrderInput');
        $typeMapper->method('canExtendTypeForClass')->willReturnCallback(static fn (string $className): bool => $className === Lamp::class);
        $schema = $this->createSchema($fixtures, false, $typeMapper);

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

    /** @return iterable<string, array{string, string, string, list<string>, string|array<string, mixed>}> */
    public static function failedExtensionProvider(): iterable
    {
        $mapperNotice = 'extends or decorates types without implementing';
        $order = '{ order(order: {title: "Tea", note: "Hot"}) }';
        foreach ([$order, '{ __type(name: "OrderInput") { name } }'] as $fails) {
            yield 'decorator, ' . $fails => ['ThrowingErrorHandler\Decorated', $fails, $order, [$mapperNotice, 'Passing an array to #[UseInputType]'], ['order' => 'Tea, Hot']];
        }
        $lamp = '{ lamp { code } }';
        foreach ([$lamp, '{ __type(name: "Lamp") { name } }'] as $fails) {
            yield 'hand-built type, ' . $fails => ['ThrowingErrorHandler\HandBuilt', $fails, $lamp, [$mapperNotice, 'Passing an array to #[Security]'], 'Access denied.'];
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

    public function testLaterRequestsGetTheInterfacesOfAType(): void
    {
        $vehicle = new MutableInterfaceType(['name' => 'Vehicle', 'fields' => ['name' => Type::string()]], Vehicle::class);
        $typeMapper = $this->createStub(TypeMapperInterface::class);
        $typeMapper->method('getSupportedClasses')->willReturn([]);
        $typeMapper->method('canMapClassToType')->willReturnCallback(static fn (string $className): bool => $className === Vehicle::class);
        $typeMapper->method('mapClassToType')->willReturn($vehicle);
        $typeMapper->method('canMapNameToType')->willReturnCallback(static fn (string $name): bool => $name === 'Vehicle');
        $typeMapper->method('mapNameToType')->willReturn($vehicle);

        $this->assertRequests(
            $this->createSchema('ThrowingErrorHandler\HandBuiltInterface', false, $typeMapper),
            '{ bicycle { ... on Vehicle { name } } }',
            'but does not list it in getSupportedClasses()',
            ['bicycle' => ['name' => 'Tandem']],
        );
    }

    public function testLaterRequestsGetThePossibleTypesOfAnInterface(): void
    {
        $this->assertRequests(
            $this->createSchema('ThrowingErrorHandler\Implementations', false),
            '{ __type(name: "Readable") { possibleTypes { name } } }',
            'Passing an array to #[Right]',
            ['__type' => ['possibleTypes' => [['name' => 'Novel'], ['name' => 'ReadableImpl']]]],
            anyOrder: true,
        );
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

    /**
     * @param string|array<string, mixed> $expected
     * @param bool $anyOrder Lists are compared without their order, which follows the file system
     */
    private function assertRequests(Schema $schema, string $query, string $notice, string|array $expected, bool $anyOrder = false): void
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
                $actual = $this->execute($schema, $query);

                if ($anyOrder) {
                    $this->assertEqualsCanonicalizing($expected, $actual, $request);

                    continue;
                }

                $this->assertSame($expected, $actual, $request);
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
    ): Schema
    {
        $string = ['type' => Type::string(), 'resolve' => static fn (): string => 'unguarded'];
        $factory = (new SchemaFactory($cache ?? new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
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
