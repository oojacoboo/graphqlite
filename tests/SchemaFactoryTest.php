<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use GraphQL\Error\DebugFlag;
use GraphQL\Executor\ExecutionResult;
use GraphQL\GraphQL;
use GraphQL\Type\SchemaConfig;
use Kcs\ClassFinder\Finder\ComposerFinder;
use Kcs\ClassFinder\Finder\RecursiveFinder;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\Psr16Adapter;
use Symfony\Component\Cache\Psr16Cache;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use TheCodingMachine\GraphQLite\AggregateControllerQueryProviderFactory;
use TheCodingMachine\GraphQLite\AggregateQueryProvider;
use TheCodingMachine\GraphQLite\Cache\FilesSnapshot;
use TheCodingMachine\GraphQLite\Cache\SnapshotClassBoundCache;
use TheCodingMachine\GraphQLite\FactoryContext;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;
use TheCodingMachine\GraphQLite\InputField;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\Mappers\CompositeTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\DuplicateMappingException;
use TheCodingMachine\GraphQLite\Mappers\Parameters\ParameterMiddlewarePipe;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperFactoryContext;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperFactoryInterface;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperInterface;
use TheCodingMachine\GraphQLite\Mappers\StaticClassListTypeMapperFactory;
use TheCodingMachine\GraphQLite\Middlewares\CostFieldMiddleware;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewarePipe;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldHandlerInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldMiddlewarePipe;
use TheCodingMachine\GraphQLite\NamingStrategy;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag\FixedMiddleware;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag\SuffixMiddleware;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DescriptionItems\AudienceFieldMiddleware;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DescriptionItems\AudienceInputFieldMiddleware;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Controllers\ContactController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\Comment;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\Company;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\Contact;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\Post;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\User;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types\CompanyType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types\ContactFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types\ContactOtherType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types\ContactType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types\ExtendedContactType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types\PostType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestSelfType;
use TheCodingMachine\GraphQLite\Tests\Mappers\Root\VoidRootTypeMapper;
use TheCodingMachine\GraphQLite\Tests\Mappers\Root\VoidRootTypeMapperFactory;

class SchemaFactoryTest extends TestCase
{
    use CollectsDeprecations;

    public function testCreateSchema(): void
    {
        $container = new BasicAutoWiringContainer(new EmptyContainer());
        $cache = new Psr16Cache(new ArrayAdapter());

        $factory = new SchemaFactory($cache, $container);
        $factory->setAuthenticationService(new VoidAuthenticationService());
        $factory->setAuthorizationService(new VoidAuthorizationService());

        $factory->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\Integration');
        $factory->addQueryProvider(new AggregateQueryProvider([]));
        $factory->addFieldMiddleware(new FieldMiddlewarePipe());
        $factory->addInputFieldMiddleware(new InputFieldMiddlewarePipe());

        $schema = $factory->createSchema();

        $this->doTestSchema($schema);
    }

    public function testSetters(): void
    {
        $container = new BasicAutoWiringContainer(new EmptyContainer());
        $cache = new Psr16Cache(new ArrayAdapter());

        $factory = new SchemaFactory($cache, $container);

        $factory->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\Integration');
        $factory->setAuthenticationService(new VoidAuthenticationService())
                ->setAuthorizationService(new VoidAuthorizationService())
                ->setNamingStrategy(new NamingStrategy())
                ->addTypeMapper(new CompositeTypeMapper())
                ->addTypeMapperFactory(new StaticClassListTypeMapperFactory([TestSelfType::class]))
                ->addRootTypeMapperFactory(new VoidRootTypeMapperFactory())
                ->addParameterMiddleware(new ParameterMiddlewarePipe())
                ->addQueryProviderFactory(new AggregateControllerQueryProviderFactory([], $container))
                ->setSchemaConfig(new SchemaConfig())
                ->setExpressionLanguage(new ExpressionLanguage(new Psr16Adapter(new Psr16Cache(new ArrayAdapter()))))
                ->devMode()
                ->prodMode();

        $schema = $factory->createSchema();

        $this->doTestSchema($schema);
    }

    public function testDevModeAndProdModeAcceptFlag(): void
    {
        $factory = new SchemaFactory(
            new Psr16Cache(new ArrayAdapter()),
            new BasicAutoWiringContainer(new EmptyContainer()),
        );
        $devMode = new ReflectionProperty($factory, 'devMode');

        $this->assertTrue($devMode->getValue($factory));
        $this->assertFalse($devMode->getValue($factory->prodMode()));
        $this->assertTrue($devMode->getValue($factory->devMode()));
        $this->assertFalse($devMode->getValue($factory->devMode(false)));
        $this->assertTrue($devMode->getValue($factory->prodMode(false)));
        $this->assertFalse($devMode->getValue($factory->prodMode(true)));
        $this->assertTrue($devMode->getValue($factory->devMode(true)));
    }

    public function testFinderInjectionWithValidMapper(): void
    {
        $factory = new SchemaFactory(
            new Psr16Cache(new ArrayAdapter()),
            new BasicAutoWiringContainer(
                new EmptyContainer(),
            ),
        );
        $factory->setAuthenticationService(new VoidAuthenticationService())
                ->setAuthorizationService(new VoidAuthorizationService())
                ->setFinder(new ComposerFinder())
                ->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\Integration');

        $schema = $factory->createSchema();

        $this->doTestSchema($schema);
    }

    public function testCreateSchemaOnlyWithFactories(): void
    {
        $container = new BasicAutoWiringContainer(new EmptyContainer());
        $cache = new Psr16Cache(new ArrayAdapter());

        $factory = new SchemaFactory($cache, $container);
        $factory->setAuthenticationService(new VoidAuthenticationService());
        $factory->setAuthorizationService(new VoidAuthorizationService());

        $factory->addTypeMapperFactory(new StaticClassListTypeMapperFactory([
            Contact::class,
            ContactFactory::class,
            ContactOtherType::class,
            ContactType::class,
            Comment::class,
            Post::class,
            PostType::class,
            Company::class,
            CompanyType::class,
            ExtendedContactType::class,
            User::class,
        ]));
        $factory->addQueryProviderFactory(new AggregateControllerQueryProviderFactory([ContactController::class], $container));

        // A second schema of the same factory gets type mappers of its own
        $this->doTestSchema($factory->createSchema());
        $this->doTestSchema($factory->createSchema());
    }

    public function testFinderInjectionWithInvalidMapper(): void
    {
        $factory = new SchemaFactory(
            new Psr16Cache(new ArrayAdapter()),
            new BasicAutoWiringContainer(
                new EmptyContainer(),
            ),
        );
        $factory->setAuthenticationService(new VoidAuthenticationService())
                ->setAuthorizationService(new VoidAuthorizationService())
                ->setFinder(new RecursiveFinder(__DIR__ . '/Annotations'))
                ->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\Integration');

        $this->doTestSchemaWithError($factory->createSchema());
    }

    public function testExceptionWithoutNamespaceForTypes(): void
    {
        $factory = new SchemaFactory(
            new Psr16Cache(new ArrayAdapter()),
            new BasicAutoWiringContainer(new EmptyContainer()),
        );

        $this->expectException(GraphQLRuntimeException::class);
        $this->expectExceptionMessage('Cannot create schema: no namespace for types found');
        $factory->createSchema();
    }

    public function testExceptionWithoutNamespaceForControllers(): void
    {
        $factory = new SchemaFactory(
            new Psr16Cache(new ArrayAdapter()),
            new BasicAutoWiringContainer(new EmptyContainer()),
        );
        $factory->addTypeMapperFactory(new StaticClassListTypeMapperFactory([TestSelfType::class]));

        $this->expectException(GraphQLRuntimeException::class);
        $this->expectExceptionMessage('Cannot create schema: no namespace for controllers found');
        $factory->createSchema();
    }

    private function execTestQuery(Schema $schema): ExecutionResult
    {
        $schema->assertValid();

        $queryString = '
        query {
            contacts {
                name
                uppercaseName
                ... on User {
                    email
                }
            }
        }
        ';

        return GraphQL::executeQuery(
            $schema,
            $queryString,
        );
    }

    private function doTestSchemaWithError(Schema $schema): void
    {
        $result = $this->execTestQuery($schema);
        $resultArr = $result->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS);
        $this->assertArrayHasKey('errors', $resultArr);
        $this->assertArrayNotHasKey('data', $resultArr);
        $this->assertCount(1, $resultArr);
        $this->assertSame('Unknown type "User"', $resultArr['errors'][0]['message']);
    }

    private function doTestSchema(Schema $schema): void
    {
        $result = $this->execTestQuery($schema);
        $resultArr = $result->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS);
        $this->assertArrayHasKey('data', $resultArr);
        $this->assertSame([
            'contacts' => [
                [
                    'name' => 'Joe',
                    'uppercaseName' => 'JOE',
                ],
                [
                    'name' => 'Bill',
                    'uppercaseName' => 'BILL',
                    'email' => 'bill@example.com',
                ],

            ],
        ], $resultArr['data']);
    }

    public function testDuplicateQueryException(): void
    {
        $factory = new SchemaFactory(
            new Psr16Cache(new ArrayAdapter()),
            new BasicAutoWiringContainer(
                new EmptyContainer(),
            ),
        );
        $factory->setAuthenticationService(new VoidAuthenticationService())
                ->setAuthorizationService(new VoidAuthorizationService())
                ->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\DuplicateQueries')
                ->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\Integration');

        $this->expectException(DuplicateMappingException::class);
        $this->expectExceptionMessage("The query/mutation/field 'duplicateQuery' is declared twice in class 'TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateQueries\TestControllerWithDuplicateQuery'. First in 'TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateQueries\TestControllerWithDuplicateQuery::testDuplicateQuery1()', second in 'TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateQueries\TestControllerWithDuplicateQuery::testDuplicateQuery2()'");
        $schema = $factory->createSchema();
        $queryString = '
        query {
            duplicateQuery
        }
        ';
        GraphQL::executeQuery(
            $schema,
            $queryString,
        );
    }

    public function testDuplicateQueryInTwoControllersException(): void
    {
        $factory = new SchemaFactory(
            new Psr16Cache(new ArrayAdapter()),
            new BasicAutoWiringContainer(
                new EmptyContainer(),
            ),
        );
        $factory->setAuthenticationService(new VoidAuthenticationService())
            ->setAuthorizationService(new VoidAuthorizationService())
            ->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\DuplicateQueriesInTwoControllers')
            ->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\Integration');

        $this->expectException(DuplicateMappingException::class);
        $this->expectExceptionMessage("The query/mutation 'duplicateQuery' is declared twice: in class 'TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\DuplicateQueriesInTwoControllers\\TestControllerWithDuplicateQuery1' and in class 'TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\DuplicateQueriesInTwoControllers\\TestControllerWithDuplicateQuery2");
        $schema = $factory->createSchema();
        $queryString = '
        query {
            duplicateQuery
        }
        ';
        GraphQL::executeQuery(
            $schema,
            $queryString,
        );
    }

    public function testMiddlewareWithoutTheMethodOfVersion9IsDeprecated(): void
    {
        $notices = $this->collectDeprecations(function (): void {
            $this->createFactory()
                ->addFieldMiddleware(new AudienceFieldMiddleware())
                ->addInputFieldMiddleware(new AudienceInputFieldMiddleware());
        });

        $this->assertSame([
            AudienceFieldMiddleware::class . ' has no processField(). GraphQLite 9 calls processField(QueryFieldDescriptor $field): QueryFieldDescriptor|null instead of process(). Add it, and let process() call it.',
            AudienceInputFieldMiddleware::class . ' has no processInputField(). GraphQLite 9 calls processInputField(InputFieldDescriptor $field): InputFieldDescriptor|null instead of process(). Add it, and let process() call it.',
        ], $notices);
    }

    public function testMiddlewaresOfGraphQLiteAreDeprecated(): void
    {
        $notices = $this->collectDeprecations(function (): void {
            $this->createFactory()
                ->addFieldMiddleware(new FieldMiddlewarePipe())
                ->addFieldMiddleware(new CostFieldMiddleware())
                ->addInputFieldMiddleware(new InputFieldMiddlewarePipe());
        });

        $this->assertSame([
            FieldMiddlewarePipe::class . ' is deprecated and removed in GraphQLite 9. Add your own middlewares to SchemaFactory one by one; it already adds those of GraphQLite.',
            InputFieldMiddlewarePipe::class . ' is deprecated and removed in GraphQLite 9. Add your own middlewares to SchemaFactory one by one; it already adds those of GraphQLite.',
        ], $notices);
    }

    public function testRootTypeMapperFactoryForTheOldContextIsDeprecated(): void
    {
        $notices = $this->collectDeprecations(function (): void {
            $this->createFactory()->addRootTypeMapperFactory(new VoidRootTypeMapperFactory());
        });

        $this->assertSame([
            VoidRootTypeMapperFactory::class . '::create() takes a RootTypeMapperFactoryContext, which GraphQLite 9 replaces with FactoryContext. Type it RootTypeMapperFactoryContext|FactoryContext to support both.',
        ], $notices);
    }

    public function testClassBoundCacheIsDeprecated(): void
    {
        $notice = ['Passing a ClassBoundCache to SchemaFactory is deprecated and removed in GraphQLite 9. Choose prodMode() or devMode(), or wrap the PSR-16 cache you pass.'];
        $cache = new Psr16Cache(new ArrayAdapter());
        $classBoundCache = new SnapshotClassBoundCache($cache, FilesSnapshot::alwaysUnchanged(...));

        $this->assertSame($notice, $this->collectDeprecations(
            static fn () => new SchemaFactory($cache, new AutowiringContainer(), $classBoundCache),
        ));
        $this->assertSame($notice, $this->collectDeprecations(
            fn () => $this->createFactory()->setClassBoundCache($classBoundCache),
        ));
        $this->assertSame([], $this->collectDeprecations(
            static fn () => (new SchemaFactory($cache, new AutowiringContainer(), null))->setClassBoundCache(null),
        ));
    }

    /** A package that supports 8.6 and 9 with one class for each extension point */
    public function testExtensionsForBothVersionsRaiseNothing(): void
    {
        $notices = $this->collectDeprecations(function (): void {
            $schema = $this->createFactory()
                ->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\AttributeBag')
                ->setAuthenticationService(new VoidAuthenticationService())
                ->addFieldMiddleware(new SuffixMiddleware())
                ->addInputFieldMiddleware(new class implements InputFieldMiddlewareInterface {
                    public function process(InputFieldDescriptor $inputFieldDescriptor, InputFieldHandlerInterface $inputFieldHandler): InputField|null
                    {
                        $field = $this->processInputField($inputFieldDescriptor);

                        return $field === null ? null : $inputFieldHandler->handle($field);
                    }

                    public function processInputField(InputFieldDescriptor $field): InputFieldDescriptor|null
                    {
                        return $field;
                    }
                })
                ->addParameterMiddleware(new FixedMiddleware())
                ->addRootTypeMapperFactory(new class implements RootTypeMapperFactoryInterface {
                    public function create(RootTypeMapperInterface $next, RootTypeMapperFactoryContext|FactoryContext $context): RootTypeMapperInterface
                    {
                        return new VoidRootTypeMapper($next);
                    }
                })
                ->addTypeMapperFactory(new StaticClassListTypeMapperFactory([TestSelfType::class]))
                ->createSchema();
            $schema->assertValid();

            $this->assertSame(['data' => ['hello' => 'Hello World!']], GraphQL::executeQuery($schema, '{ hello }')->toArray());
        });

        $this->assertSame([], $notices);
    }

    private function createFactory(): SchemaFactory
    {
        return new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer());
    }
}
