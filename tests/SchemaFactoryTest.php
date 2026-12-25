<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use GraphQL\Error\DebugFlag;
use GraphQL\Executor\ExecutionResult;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\EnumType;
use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\OutputType;
use GraphQL\Type\Definition\Type;
use GraphQL\Type\SchemaConfig;
use GraphQL\Utils\SchemaPrinter;
use Kcs\ClassFinder\Finder\ComposerFinder;
use Kcs\ClassFinder\Finder\RecursiveFinder;
use phpDocumentor\Reflection\DocBlock;
use phpDocumentor\Reflection\Type as PhpType;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;
use stdClass;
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
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperFactoryInterface;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperInterface;
use TheCodingMachine\GraphQLite\Mappers\StaticClassListTypeMapperFactory;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperFactoryInterface;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperInterface;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldHandlerInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\NamingStrategy;
use TheCodingMachine\GraphQLite\Operation;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\QueryProviderFactoryInterface;
use TheCodingMachine\GraphQLite\QueryProviderInterface;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag\FixedMiddleware;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag\SuffixMiddleware;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Controllers\ContactController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\Comment;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\Company;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\Contact;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\Position;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\Post;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\User;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types\CompanyType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types\ContactFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types\ContactOtherType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types\ContactType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types\ExtendedContactType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types\PostType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks\CapturingTypeMapperFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestSelfType;
use TheCodingMachine\GraphQLite\Tests\Mappers\Root\VoidRootTypeMapper;
use TheCodingMachine\GraphQLite\Tests\Mappers\Root\VoidRootTypeMapperFactory;

use function file_get_contents;
use function strtr;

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

    #[TestWith([true])]
    #[TestWith([false])]
    public function testExtensionsKeepTheirOrder(bool $devMode): void
    {
        $schema = $this->createFactory()
            ->devMode($devMode)
            ->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\Integration')
            ->addFieldMiddleware(new class implements FieldMiddlewareInterface {
                public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor
                {
                    return $field->getName() === 'echoDate' ? $field->withDescription('From a middleware') : $field;
                }
            })
            // The first one wins, and both come before the mapper of enums
            ->addRootTypeMapperFactory($this->positionMapperFactory('First'))
            ->addRootTypeMapperFactory($this->positionMapperFactory('Second'))
            // Comment comes from the namespace, and stdClass from the mapper that no factory made
            ->addTypeMapperFactory(new CapturingTypeMapperFactory(new StaticTypeMapper([
                Comment::class => $this->objectType('Comment', 'fromFactory'),
                stdClass::class => $this->objectType('Extra', 'fromFactory'),
            ])))
            ->addTypeMapper(new StaticTypeMapper([
                Comment::class => $this->objectType('Comment', 'fromMapper'),
                stdClass::class => $this->objectType('Extra', 'fromMapper'),
            ]))
            // The last one wins
            ->addQueryProviderFactory(new class ($this->queryProvider(['blogs' => 'From a factory'])) implements QueryProviderFactoryInterface {
                public function __construct(private readonly QueryProviderInterface $queryProvider)
                {
                }

                public function create(FactoryContext $context): QueryProviderInterface
                {
                    return $this->queryProvider;
                }
            })
            ->addQueryProvider($this->queryProvider(['blogs' => 'From a provider', 'company' => 'From a provider']))
            ->createSchema();

        $this->assertSame(
            strtr((string) file_get_contents(__DIR__ . '/Fixtures/Integration.graphql'), [
                "  blogs: [Blog!]!\n" => "\n  \"From a factory\"\n  blogs: String\n\n",
                "  company(id: String!): Company!\n" => "\n  \"From a provider\"\n  company: String\n\n",
                "  echoDate(date: DateTime!): DateTime!\n" => "\n  \"From a middleware\"\n  echoDate(date: DateTime!): DateTime!\n\n",
                "enum Position {\n  Off\n  On\n}" => "enum Position {\n  First\n}",
                'input FilterInput {' => "type Extra {\n  fromMapper: String\n}\n\ninput FilterInput {",
            ]),
            SchemaPrinter::doPrint($schema, ['sortTypes' => true, 'sortFields' => true]),
        );
    }

    public function testTypeMapperFactoryCanUseTheTypesOfTheNamespaces(): void
    {
        $typeMapperFactory = new class implements TypeMapperFactoryInterface {
            public string $contactType;

            public function create(FactoryContext $context): TypeMapperInterface
            {
                $this->contactType = $context->recursiveTypeMapper->mapClassToType(Contact::class, null)->name;

                return new StaticTypeMapper();
            }
        };
        $this->createFactory()
            ->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\Integration')
            ->addTypeMapperFactory($typeMapperFactory)
            ->createSchema();

        $this->assertSame('Contact', $typeMapperFactory->contactType);
    }

    public function testFactoriesReceiveOneContext(): void
    {
        $rootTypeMapperFactory = new class implements RootTypeMapperFactoryInterface {
            public FactoryContext $context;

            public function create(RootTypeMapperInterface $next, FactoryContext $context): RootTypeMapperInterface
            {
                $this->context = $context;

                return $next;
            }
        };
        $typeMapperFactory = new CapturingTypeMapperFactory();
        $queryProviderFactory = new class implements QueryProviderFactoryInterface {
            public FactoryContext $context;

            public function create(FactoryContext $context): QueryProviderInterface
            {
                $this->context = $context;

                return new AggregateQueryProvider([]);
            }
        };
        $this->createFactory()
            ->addRootTypeMapperFactory($rootTypeMapperFactory)
            ->addTypeMapperFactory($typeMapperFactory)
            ->addQueryProviderFactory($queryProviderFactory)
            ->createSchema();

        $this->assertSame($rootTypeMapperFactory->context, $typeMapperFactory->context);
        $this->assertSame($rootTypeMapperFactory->context, $queryProviderFactory->context);
    }

    public function testEachSchemaGetsACopyOfTheConfig(): void
    {
        $config = SchemaConfig::create()->setAssumeValid(true);
        $factory = $this->createFactory()
            ->addTypeMapper(new StaticTypeMapper())
            ->addQueryProvider($this->queryProvider(['first' => 'In both schemas']))
            ->setSchemaConfig($config);

        $firstSchema = $factory->createSchema();
        $secondSchema = $factory->addQueryProvider($this->queryProvider(['added' => 'In the second schema']))->createSchema();

        $this->assertSame(['data' => ['first' => 'In both schemas']], GraphQL::executeQuery($firstSchema, '{ first }')->toArray());
        $this->assertSame(
            'Cannot query field "added" on type "Query".',
            GraphQL::executeQuery($firstSchema, '{ added }')->errors[0]->getMessage(),
        );
        $this->assertSame(
            ['data' => ['first' => 'In both schemas', 'added' => 'In the second schema']],
            GraphQL::executeQuery($secondSchema, '{ first added }')->toArray(),
        );

        $this->assertNull($config->getQuery());
        $this->assertNull($config->getTypeLoader());
        $this->assertTrue($firstSchema->getConfig()->getAssumeValid());
        $this->assertNotNull($firstSchema->getConfig()->getQuery());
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
                    public function create(RootTypeMapperInterface $next, FactoryContext $context): RootTypeMapperInterface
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

    private function objectType(string $name, string $fieldName): ObjectType
    {
        return new ObjectType(['name' => $name, 'fields' => [$fieldName => Type::string()]]);
    }

    /** @param array<string, string> $queries What each field returns and has as its description, by name */
    private function queryProvider(array $queries): QueryProviderInterface
    {
        return new class ($queries) implements QueryProviderInterface {
            /** @param array<string, string> $queries */
            public function __construct(private readonly array $queries)
            {
            }

            /** @return array<string, FieldDefinition> */
            public function getFields(Operation $operation): array
            {
                $fields = [];
                foreach ($operation === Operation::Query ? $this->queries : [] as $name => $text) {
                    $fields[$name] = new FieldDefinition([
                        'name' => $name,
                        'type' => Type::string(),
                        'description' => $text,
                        'resolve' => static fn (): string => $text,
                    ]);
                }

                return $fields;
            }
        };
    }

    /** Maps the enum Position to an enum with one value */
    private function positionMapperFactory(string $value): RootTypeMapperFactoryInterface
    {
        return new class (new EnumType(['name' => 'Position', 'values' => [$value]])) implements RootTypeMapperFactoryInterface {
            public function __construct(private readonly EnumType $position)
            {
            }

            public function create(RootTypeMapperInterface $next, FactoryContext $context): RootTypeMapperInterface
            {
                return new class ($next, $this->position) extends VoidRootTypeMapper {
                    public function __construct(RootTypeMapperInterface $next, private readonly EnumType $position)
                    {
                        parent::__construct($next);
                    }

                    public function toGraphQLOutputType(PhpType $type, OutputType|null $subType, ReflectionMethod|ReflectionProperty $reflector, DocBlock $docBlockObj): OutputType&Type
                    {
                        return (string) $type === '\\' . Position::class ? $this->position : parent::toGraphQLOutputType($type, $subType, $reflector, $docBlockObj);
                    }

                    public function toGraphQLInputType(PhpType $type, InputType|null $subType, string $argumentName, ReflectionMethod|ReflectionProperty $reflector, DocBlock $docBlockObj): InputType&Type
                    {
                        return (string) $type === '\\' . Position::class ? $this->position : parent::toGraphQLInputType($type, $subType, $argumentName, $reflector, $docBlockObj);
                    }

                    public function mapNameToType(string $typeName): NamedType&Type
                    {
                        return $typeName === $this->position->name ? $this->position : parent::mapNameToType($typeName);
                    }
                };
            }
        };
    }
}
