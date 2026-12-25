<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use ArrayObject;
use FilesystemIterator;
use GraphQL\Error\DebugFlag;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\Type;
use GraphQL\Utils\SchemaPrinter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\SimpleCache\CacheInterface;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\AggregateControllerQueryProviderFactory;
use TheCodingMachine\GraphQLite\AggregateQueryProvider;
use TheCodingMachine\GraphQLite\Discovery\Cache\HardClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\FactoryContext;
use TheCodingMachine\GraphQLite\GlobControllerQueryProvider;
use TheCodingMachine\GraphQLite\LazyQueryProviderInterface;
use TheCodingMachine\GraphQLite\Mappers\DuplicateMappingException;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Operation;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\QueryProviderFactoryInterface;
use TheCodingMachine\GraphQLite\QueryProviderInterface;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateQueriesInTwoControllers\TestControllerWithDuplicateQuery1;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateQueriesInTwoControllers\TestControllerWithDuplicateQuery2;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateTypeNames\Item1;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateTypeNames\Item2;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateTypeNames\Shape;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateTypeNames\ShapeController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateTypeNames\ShapeImpl;
use TheCodingMachine\GraphQLite\Tests\Fixtures\LazyRootFields\HiddenController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\LazyRootFields\LeaveOut;
use TheCodingMachine\GraphQLite\Tests\Fixtures\LazyRootFields\OtherController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\LazyRootFields\PlainController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\LazyRootFields\RenamedController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\LazyRootFields\RenameTo;

use function array_column;
use function array_filter;
use function array_keys;
use function array_map;
use function array_unique;
use function end;
use function escapeshellarg;
use function exec;
use function implode;
use function mkdir;
use function rmdir;
use function Safe\file_put_contents;
use function Safe\json_decode;
use function Safe\realpath;
use function Safe\touch;
use function sort;
use function str_contains;
use function sys_get_temp_dir;
use function time;
use function uniqid;
use function unlink;

use const PHP_BINARY;

/** @see https://github.com/thecodingmachine/graphqlite/issues/569 */
class LazyRootFieldsTest extends TestCase
{
    private const CONTROLLERS = [PlainController::class, OtherController::class, HiddenController::class, RenamedController::class];

    /** @var ArrayObject<int, string> Controllers fetched from the container */
    private ArrayObject $fetched;

    /** @var ArrayObject<int, string> Root fields that went through the field middlewares, by their declared name */
    private ArrayObject $built;

    /** @var ArrayObject<int, string> Keys read from the PSR-16 cache */
    private ArrayObject $cacheReads;

    private CacheInterface $cache;

    private string|null $directory = null;

    protected function setUp(): void
    {
        $this->fetched = new ArrayObject();
        $this->built = new ArrayObject();
        $this->cacheReads = new ArrayObject();
        $this->cache = new class (new ArrayAdapter(), $this->cacheReads) extends Psr16Cache {
            public function __construct(ArrayAdapter $adapter, private readonly ArrayObject $reads)
            {
                parent::__construct($adapter);
            }

            /** @param iterable<string> $keys */
            public function getMultiple($keys, $default = null): iterable
            {
                foreach ($keys as $key) {
                    $this->reads[] = $key;
                }

                return parent::getMultiple($keys, $default);
            }
        };
    }

    protected function tearDown(): void
    {
        if ($this->directory === null) {
            return;
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->directory);
    }

    /** @return iterable<string, array{string, string}> */
    public static function operations(): iterable
    {
        yield 'query' => ['{ plain }', 'plain'];
        yield 'query with an explicit name' => ['{ named }', 'named'];
        yield 'mutation' => ['mutation { doPlain }', 'doPlain'];
        yield 'subscription' => ['subscription { onPlain }', 'onPlain'];
    }

    #[DataProvider('operations')]
    public function testBuildsOnlyTheFieldInUse(string $query, string $fieldName): void
    {
        $this->factory()->createSchema()->getTypeMap();
        $this->resetCounters();

        $result = $this->execute($this->factory()->createSchema(), $query);

        $this->assertArrayHasKey('data', $result);
        $this->assertSame([PlainController::class], $this->fetched->getArrayCopy());
        $this->assertSame([$fieldName], $this->built->getArrayCopy());
        $this->assertCount(1, array_filter($this->cacheReads->getArrayCopy(), static fn (string $key) => str_contains($key, 'globQueryProvider')));
    }

    public function testBuildsOnlyTheFieldInUseOnAColdCache(): void
    {
        $this->assertSame(['data' => ['plain' => 'plain']], $this->execute($this->factory()->createSchema(), '{ plain }'));
        $this->assertSame([PlainController::class], $this->fetched->getArrayCopy());
        $this->assertSame(['plain'], $this->built->getArrayCopy());
    }

    public function testMetaFieldsBuildNoRootField(): void
    {
        $schema = $this->factory()->createSchema();

        $this->assertSame(['data' => ['__typename' => 'Query']], $this->execute($schema, '{ __typename }'));
        $this->assertSame(
            ['data' => ['__type' => ['name' => 'String'], '__schema' => ['queryType' => ['name' => 'Query']]]],
            $this->execute($schema, '{ __type(name: "String") { name } __schema { queryType { name } } }'),
        );
        $this->assertSame([], $this->built->getArrayCopy());
        $this->assertSame([], $this->fetched->getArrayCopy());
    }

    public function testCompleteListsHoldEveryField(): void
    {
        $queries = ['plain', 'named', 'other', 'renamed'];
        $schema = $this->factory()->createSchema();

        $this->assertSame($queries, array_keys($schema->getQueryType()->getFields()));
        $this->assertSame($queries, $schema->getQueryType()->getFieldNames());
        $this->assertSame(['doPlain', 'doOther'], array_keys($schema->getMutationType()->getFields()));
        $this->assertSame(['onPlain', 'onOther'], array_keys($schema->getSubscriptionType()->getFields()));

        // Same order and content when a field was found on its own first.
        $usedSchema = $this->factory()->createSchema();
        $this->execute($usedSchema, '{ other }');
        $this->assertSame($queries, $this->introspectedNames($usedSchema));
        $this->assertSame(SchemaPrinter::doPrint($schema), SchemaPrinter::doPrint($usedSchema));

        $usedSchema->assertValid();
    }

    public function testKeepsTheInstanceOfAFieldFoundBeforeTheCompleteList(): void
    {
        $queryType = $this->factory()->createSchema()->getQueryType();
        $field = $queryType->getField('plain');

        $this->assertSame($field, $queryType->getField('plain'));
        $this->assertSame($field, $queryType->getFields()['plain']);
        $this->assertSame($field, $queryType->findField('plain'));
    }

    public function testFieldThatAMiddlewareLeavesOutIsAbsent(): void
    {
        foreach (['cold cache', 'warm cache'] as $message) {
            $result = $this->execute($this->factory()->createSchema(), '{ secret }');
            $this->assertSame('Cannot query field "secret" on type "Query".', $result['errors'][0]['message'], $message);

            $result = $this->execute($this->factory()->createSchema(), 'mutation { doSecret }');
            $this->assertStringStartsWith('Cannot query field "doSecret" on type "Mutation".', $result['errors'][0]['message'], $message);

            $schema = $this->factory()->createSchema();
            $this->assertNull($schema->getQueryType()->findField('secret'), $message);
            $this->assertFalse($schema->getQueryType()->hasField('secret'), $message);
            $this->assertNotContains('secret', $this->introspectedNames($schema), $message);
        }
    }

    public function testRenamedFieldAnswersToItsNewNameOnly(): void
    {
        foreach (['cold cache', 'warm cache'] as $message) {
            $this->assertSame(['data' => ['renamed' => 'renamed']], $this->execute($this->factory()->createSchema(), '{ renamed }'), $message);

            $result = $this->execute($this->factory()->createSchema(), '{ declared }');
            $this->assertStringStartsWith('Cannot query field "declared" on type "Query".', $result['errors'][0]['message'], $message);
        }
    }

    public function testDuplicateIsRefusedWhicheverFieldIsUsed(): void
    {
        $controllers = [PlainController::class, TestControllerWithDuplicateQuery1::class, TestControllerWithDuplicateQuery2::class];

        foreach (['cold cache', 'warm cache'] as $message) {
            try {
                $this->execute($this->factory($controllers)->createSchema(), '{ plain }');
                $this->fail('The duplicate was not refused on a ' . $message);
            } catch (DuplicateMappingException $e) {
                $this->assertSame(
                    "The query/mutation 'duplicateQuery' is declared twice: in class '" . TestControllerWithDuplicateQuery1::class . "' and in class '" . TestControllerWithDuplicateQuery2::class . "'",
                    $e->getMessage(),
                );
            }
        }

        // Mutations have no duplicate, so they are unaffected, as before.
        $this->assertSame(['data' => ['doPlain' => 'doPlain']], $this->execute($this->factory($controllers)->createSchema(), 'mutation { doPlain }'));
    }

    public function testDuplicateIsAcceptedWhenAMiddlewareDropsOne(): void
    {
        $controllers = [PlainController::class, TestControllerWithDuplicateQuery1::class, TestControllerWithDuplicateQuery2::class];
        $dropOne = new class implements FieldMiddlewareInterface {
            public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor|null
            {
                return str_contains($field->getOriginalResolver()->toString(), 'DuplicateQuery1') ? null : $field;
            }
        };

        $schema = $this->factory($controllers)->addFieldMiddleware($dropOne)->createSchema();
        $this->assertSame(
            ['data' => ['duplicateQuery' => 'string2', 'plain' => 'plain']],
            $this->execute($schema, '{ duplicateQuery plain }'),
        );
    }

    public function testDuplicateTypeNameIsReportedWhenEveryTypeIsBuilt(): void
    {
        $classes = [PlainController::class, Item1::class, Item2::class];

        $this->assertSame(['data' => ['plain' => 'plain']], $this->execute($this->factory($classes)->createSchema(), '{ plain }'));

        $listTypes = fn () => $this->execute($this->factory($classes)->createSchema(), '{ __schema { types { name } } }');
        $assertValid = fn () => $this->factory($classes)->createSchema()->assertValid();
        foreach ([$listTypes, $assertValid] as $buildEveryType) {
            try {
                $buildEveryType();
                $this->fail('The duplicate was not reported');
            } catch (DuplicateMappingException $e) {
                $this->assertSame("The type 'Item' is created by 2 different classes: '" . Item1::class . "' and '" . Item2::class . "'", $e->getMessage());
            }
        }
    }

    public function testTypeNamedLikeTheGeneratedTypeOfItsInterfaceIsReported(): void
    {
        $listTypes = '{ __schema { types { name } } }';
        foreach ([$listTypes, '{ shape { name } drawing { name } }'] as $query) {
            $schema = $this->factory([ShapeController::class, Shape::class, ShapeImpl::class])->createSchema();

            try {
                $this->execute($schema, $query);
                $this->fail('The duplicate was not reported');
            } catch (DuplicateMappingException $e) {
                $this->assertSame("The type 'ShapeImpl' is created by 2 different classes: '" . Shape::class . "' and '" . ShapeImpl::class . "'", $e->getMessage());
            }
        }
    }

    /** Some types are registered by the field that returns them, so they can't be looked up by name before. */
    public function testFindsTypesThatOnlyExistOnceAnotherFieldIsBuilt(): void
    {
        $schema = fn (string $fixtures) => (new SchemaFactory($this->cache, $this->container()))
            ->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\' . $fixtures)
            ->setAuthenticationService(new VoidAuthenticationService())
            ->setAuthorizationService(new VoidAuthorizationService())
            ->createSchema();

        $this->assertSame(
            ['data' => ['__type' => ['kind' => 'UNION']]],
            $this->execute($schema('Integration'), '{ __type(name: "UnionProductSpecialProduct") { kind } }'),
        );
        $this->assertSame(
            ['data' => ['__type' => ['kind' => 'INTERFACE']]],
            $this->execute($schema('AnnotatedInterfaces'), '{ __type(name: "ClassAInterface") { kind } }'),
        );
        // Not returned by any root field.
        $this->assertSame(
            ['data' => ['__type' => ['kind' => 'OBJECT']]],
            $this->execute($schema('AnnotatedInterfaces'), '{ __type(name: "QuxImpl") { kind } }'),
        );
        $this->assertSame(
            ['data' => ['getProduct' => ['name' => 'Special box']]],
            $this->execute(
                $schema('Integration'),
                'fragment product on UnionProductSpecialProduct { ... on SpecialProduct { name } } { getProduct { ...product } }',
            ),
        );

        $result = GraphQL::executeQuery($schema('Integration'), '{ __type(name: "Nope") { kind } }')->toArray();
        $this->assertSame('Unknown type "Nope"', $result['errors'][0]['message']);
    }

    public function testCustomQueryProvidersNextToLazyFields(): void
    {
        $queryProvider = new class implements QueryProviderInterface {
            /** @var list<Operation> */
            public array $calls = [];

            public function getFields(Operation $operation): array
            {
                $this->calls[] = $operation;

                return match ($operation) {
                    // "other" overrides OtherController::other(): the last provider wins.
                    Operation::Query => ['custom' => $this->field('custom'), 'other' => $this->field('other')],
                    Operation::Mutation => ['doCustom' => $this->field('doCustom')],
                    Operation::Subscription => [],
                };
            }

            private function field(string $name): FieldDefinition
            {
                return new FieldDefinition(['name' => $name, 'type' => Type::string(), 'resolve' => static fn () => 'from provider']);
            }
        };
        $factory = fn () => $this->factory([PlainController::class, OtherController::class])
            ->addQueryProvider($queryProvider)
            ->addQueryProviderFactory(new AggregateControllerQueryProviderFactory([RenamedController::class], $this->container()));

        $this->assertSame(
            ['data' => ['plain' => 'plain', 'custom' => 'from provider', 'other' => 'from provider']],
            $this->execute($factory()->createSchema(), '{ plain custom other }'),
        );
        $this->assertSame([Operation::Query], $queryProvider->calls);
        $this->assertNotContains('named', $this->built->getArrayCopy());

        $this->assertSame(['data' => ['renamed' => 'renamed']], $this->execute($factory()->createSchema(), '{ renamed }'));
        $this->assertSame(['data' => ['doCustom' => 'from provider']], $this->execute($factory()->createSchema(), 'mutation { doCustom }'));
        $this->assertSame(
            ['plain', 'named', 'other', 'custom', 'renamed'],
            $this->introspectedNames($factory()->createSchema()),
        );
    }

    /** @return iterable<string, array{list<array<int|string, FieldDefinition>>, string}> */
    public static function providersHoldingTheNameOfAControllerField(): iterable
    {
        yield 'field under its name' => [[['plain' => self::field('plain', 'field')]], 'field'];
        yield 'field without a key' => [[[self::field('plain', 'field')]], 'field'];
        yield 'field with another name' => [[['plain' => self::field('other', 'field')]], 'plain'];
        yield 'field without a key, then one under its name' => [[[self::field('plain', 'first')], ['plain' => self::field('plain', 'second')]], 'second'];
    }

    /**
     * @param list<array<int|string, FieldDefinition>> $queryLists The queries of each provider added after the controllers
     * @param string $expected What the field returns
     */
    #[DataProvider('providersHoldingTheNameOfAControllerField')]
    public function testCustomQueryProvidersKeepTheirPrecedence(array $queryLists, string $expected): void
    {
        $factory = $this->factory([PlainController::class]);
        foreach ($queryLists as $queries) {
            $factory->addQueryProvider($this->providerOf(Operation::Query, $queries));
        }

        $this->assertSame(['data' => ['plain' => $expected]], $this->execute($factory->createSchema(), '{ plain }'));
    }

    /** @return iterable<string, array{Operation, string, string}> */
    public static function otherOperations(): iterable
    {
        yield 'mutation' => [Operation::Mutation, 'mutation { doPlain }', 'doPlain'];
        yield 'subscription' => [Operation::Subscription, 'subscription { onPlain }', 'onPlain'];
    }

    #[DataProvider('otherOperations')]
    public function testCustomMutationsAndSubscriptionsKeepTheirPrecedence(Operation $operation, string $query, string $name): void
    {
        $queryProvider = $this->providerOf($operation, [$name => self::field($name, 'field')]);

        $schema = $this->factory([PlainController::class])->addQueryProvider($queryProvider)->createSchema();

        $this->assertSame(['data' => [$name => 'field']], $this->execute($schema, $query));
        $this->assertSame([], $this->built->getArrayCopy());
    }

    public function testFieldNamedLikeTheDeclaredNameOfARenamedField(): void
    {
        $queryProvider = $this->providerOf(Operation::Query, ['declared' => self::field('declared', 'from provider')]);
        $factory = fn () => $this->factory([RenamedController::class])->addQueryProvider($queryProvider);

        $this->assertSame(
            ['data' => ['renamed' => 'renamed', 'declared' => 'from provider']],
            $this->execute($factory()->createSchema(), '{ renamed declared }'),
        );
        $this->assertSame(['renamed', 'declared'], $this->introspectedNames($factory()->createSchema()));
    }

    public function testUnknownFieldBuildsEachFieldOnce(): void
    {
        $this->assertArrayHasKey('errors', $this->execute($this->factory()->createSchema(), '{ nope }'));

        $built = $this->built->getArrayCopy();
        $this->assertContains('plain', $built);
        $this->assertSame(array_unique($built), $built);
    }

    public function testLazyQueryProviderAfterTheControllersBuildsNoOtherField(): void
    {
        $queryProvider = $this->createStub(LazyQueryProviderInterface::class);
        $queryProvider->method('getFields')->willReturn([]);
        $queryProvider->method('findField')->willReturn(null);

        $schema = $this->factory()->addQueryProvider($queryProvider)->createSchema();

        $this->assertSame(['data' => ['plain' => 'plain']], $this->execute($schema, '{ plain }'));
        $this->assertSame(['plain'], $this->built->getArrayCopy());
    }

    /** Its null is final, so a field that a middleware hides or renames in the controllers uncovers the one before it */
    public function testControllersAfterAnotherQueryProvider(): void
    {
        $controllers = new class implements QueryProviderFactoryInterface {
            public function create(FactoryContext $context): QueryProviderInterface
            {
                return new GlobControllerQueryProvider(
                    $context->fieldsBuilder,
                    $context->container,
                    new StaticClassFinder([PlainController::class, HiddenController::class, RenamedController::class]),
                    new HardClassFinderComputedCache(new Psr16Cache(new ArrayAdapter())),
                );
            }
        };
        $factory = fn () => $this->factory([OtherController::class])
            ->addQueryProvider($this->providerOf(Operation::Query, array_map(
                static fn (string $name) => self::field($name, 'from provider'),
                ['plain', 'secret', 'declared'],
            )))
            ->addQueryProviderFactory($controllers);

        $this->assertSame(['data' => ['plain' => 'plain']], $this->execute($factory()->createSchema(), '{ plain }'));
        $this->assertSame(['plain'], $this->built->getArrayCopy());
        $this->assertSame(
            ['data' => ['secret' => 'from provider', 'declared' => 'from provider', 'renamed' => 'renamed', 'other' => 'other']],
            $this->execute($factory()->createSchema(), '{ secret declared renamed other }'),
        );
        $this->assertSame(
            ['other', 'plain', 'secret', 'declared', 'named', 'renamed'],
            $this->introspectedNames($factory()->createSchema()),
        );
    }

    public function testNestedAggregateQueryProviderKeepsItsPrecedence(): void
    {
        $nested = new AggregateQueryProvider([$this->providerOf(Operation::Query, ['plain' => self::field('plain', 'nested')])]);
        $schema = $this->factory([PlainController::class])->addQueryProvider($nested)->createSchema();

        $this->assertSame(['data' => ['plain' => 'nested', 'named' => 'named']], $this->execute($schema, '{ plain named }'));
        $this->assertSame(['named'], $this->built->getArrayCopy());
    }

    public function testSharedSchemaBuildsEachFieldOnce(): void
    {
        $schema = $this->factory()->createSchema();
        $this->execute($schema, '{ plain }');
        $this->execute($schema, '{ plain other }');
        $this->assertSame(['plain', 'other'], $this->built->getArrayCopy());

        // Warmed up at worker boot, as the documentation asks.
        $schema = $this->factory()->createSchema();
        $this->resetCounters();
        $schema->getTypeMap();
        $built = $this->built->getArrayCopy();
        sort($built);
        $this->assertSame(['declared', 'doOther', 'doPlain', 'doSecret', 'named', 'onOther', 'onPlain', 'other', 'plain', 'secret'], $built);

        $this->resetCounters();
        $this->assertSame(['data' => ['plain' => 'plain', 'renamed' => 'renamed']], $this->execute($schema, '{ plain renamed }'));
        $this->assertArrayHasKey('errors', $this->execute($schema, '{ secret }'));
        $this->assertSame([], $this->built->getArrayCopy());
        $this->assertSame([], $this->fetched->getArrayCopy());
    }

    /** PHP cannot reload a class, so each request runs in its own process, sharing a file cache. */
    public function testDevModePicksUpEditedControllers(): void
    {
        $directory = $this->directory = realpath(sys_get_temp_dir()) . '/' . uniqid('graphqlite-lazy-');
        mkdir($directory . '/src', recursive: true);
        $modified = time() - 100;
        $write = static function (string $class, string $body) use ($directory, &$modified): void {
            file_put_contents(
                $directory . '/src/' . $class . '.php',
                '<?php namespace LazyDevMode; use TheCodingMachine\GraphQLite\Annotations\Query; class ' . $class . ' { ' . $body . ' }',
            );
            // filemtime() has a resolution of one second.
            touch($directory . '/src/' . $class . '.php', $modified++);
        };
        $request = static function (string $query) use ($directory): array {
            exec(implode(' ', array_map(escapeshellarg(...), [PHP_BINARY, __DIR__ . '/../Fixtures/LazyRootFields/dev-mode-request.php', $directory, $query])) . ' 2>&1', $output);

            // A dependency may print PHP warnings before the response.
            return json_decode(end($output), true);
        };

        $write('First', '#[Query] public function one(): string { return "1"; }');
        $write('Second', '#[Query] public function stable(): string { return "s"; }');
        $this->assertSame(['data' => ['one' => '1']], $request('{ one }'));

        $write('First', '#[Query] public function one(): string { return "1"; } #[Query] public function two(): string { return "2"; }');
        $this->assertSame(['data' => ['two' => '2']], $request('{ two }'), 'added');

        $write('First', '#[Query] public function uno(): string { return "1"; } #[Query] public function two(): string { return "2"; }');
        $this->assertSame(['data' => ['uno' => '1', 'stable' => 's']], $request('{ uno stable }'), 'renamed');
        $this->assertStringStartsWith('Cannot query field "one"', $request('{ one }')['errors'][0]['message'], 'renamed');

        $write('First', '#[Query] public function uno(): string { return "1"; }');
        $this->assertStringStartsWith('Cannot query field "two"', $request('{ two }')['errors'][0]['message'], 'removed');

        $write('Third', '#[Query] public function three(): string { return "3"; }');
        $this->assertSame(['data' => ['three' => '3']], $request('{ three }'), 'added in a new file');
    }

    private static function field(string $name, string $value): FieldDefinition
    {
        return new FieldDefinition(['name' => $name, 'type' => Type::string(), 'resolve' => static fn () => $value]);
    }

    /** @param array<int|string, FieldDefinition> $fields */
    private function providerOf(Operation $operation, array $fields): QueryProviderInterface
    {
        $queryProvider = $this->createStub(QueryProviderInterface::class);
        $queryProvider->method('getFields')->willReturnCallback(static fn (Operation $asked) => $asked === $operation ? $fields : []);

        return $queryProvider;
    }

    /** @param list<class-string> $controllers */
    private function factory(array $controllers = self::CONTROLLERS): SchemaFactory
    {
        $middleware = new class ($this->built) implements FieldMiddlewareInterface {
            public function __construct(private readonly ArrayObject $built)
            {
            }

            public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor|null
            {
                $this->built[] = $field->getName();
                if ($field->getAttributes()->get(LeaveOut::class) !== null) {
                    return null;
                }

                $renameTo = $field->getMiddlewareAnnotations()->getAnnotationByType(RenameTo::class);

                return $renameTo ? $field->withName($renameTo->name) : $field;
            }
        };

        return (new SchemaFactory($this->cache, $this->container()))
            ->addNamespace('Unused')
            ->setFinder(new StaticClassFinder($controllers))
            ->addFieldMiddleware($middleware)
            ->prodMode();
    }

    private function container(): ContainerInterface
    {
        return new class ($this->fetched) implements ContainerInterface {
            private BasicAutoWiringContainer $container;

            public function __construct(private readonly ArrayObject $fetched)
            {
                $this->container = new BasicAutoWiringContainer(new EmptyContainer());
            }

            public function get(string $id): mixed
            {
                $this->fetched[] = $id;

                return $this->container->get($id);
            }

            public function has(string $id): bool
            {
                return $this->container->has($id);
            }
        };
    }

    private function resetCounters(): void
    {
        $this->fetched->exchangeArray([]);
        $this->built->exchangeArray([]);
        $this->cacheReads->exchangeArray([]);
    }

    /** @return array<string, mixed> */
    private function execute(Schema $schema, string $query): array
    {
        return GraphQL::executeQuery($schema, $query)->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS);
    }

    /** @return list<string> */
    private function introspectedNames(Schema $schema): array
    {
        return array_column($this->execute($schema, '{ __schema { queryType { fields { name } } } }')['data']['__schema']['queryType']['fields'], 'name');
    }
}
