<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\Error\DebugFlag;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use Laminas\Diactoros\Response\TextResponse;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\SimpleCache\CacheInterface;
use ReflectionClass;
use stdClass;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Context\Context;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\Http\Psr15GraphQLMiddlewareBuilder;
use TheCodingMachine\GraphQLite\Mappers\StaticClassListTypeMapperFactory;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Operation;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Tests\AbstractQueryProvider;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\Broken;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\ExtendedTwice\FirstExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\ExtendedTwice\Lamp;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\ExtendedTwice\LampController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\HandBuiltList\Models\Playlist;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\OperationSubclass\HelperWithBrokenAttribute;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\OperationSubclass\MixedController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\PorpaginasExtension\Note;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Shared\InterfaceWithBrokenAttribute;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\TwoNamedTypeExtensions\EmailExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\TwoNamedTypeExtensions\PhoneExtension;

use function array_map;
use function basename;
use function class_exists;
use function filemtime;
use function glob;
use function in_array;
use function sort;
use function spl_autoload_register;
use function spl_autoload_unregister;
use function touch;

/**
 * Code that raises no error in 8.x but means something else in GraphQLite 9
 *
 * Each fixture namespace also holds the nearest forms that mean the same in both, so the exact list of notices shows
 * that these stay silent.
 */
final class ChangedInV9Test extends AbstractQueryProvider
{
    use CollectsDeprecations;

    private const FIXTURES = 'TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\\';

    /** The notices about subclasses need the attribute classes loaded, and the order the finder loads them in differs. */
    protected function setUp(): void
    {
        foreach (glob(__DIR__ . '/../Fixtures/ChangedInV9/Attributes/A*.php') as $file) {
            class_exists(self::FIXTURES . 'Attributes\\' . basename($file, '.php'));
        }
    }

    public function testAccessAttributesOnAClass(): void
    {
        $this->assertNotices(
            [
                '#[AdminOnly] on class ' . self::FIXTURES . 'ClassAccess\Invoice has no effect: its fields are NOT protected by it. GraphQLite 9 refuses it. Put it on each method or property it is meant for.',
                '#[Logged] on class ' . self::FIXTURES . 'ClassAccess\Invoice has no effect: its fields are NOT protected by it. GraphQLite 9 refuses it. Put it on each method or property it is meant for.',
                '#[Right] on class ' . self::FIXTURES . 'ClassAccess\InvoiceInput has no effect: its fields are NOT protected by it. GraphQLite 9 refuses it. Put it on each method or property it is meant for.',
                '#[Security] on class ' . self::FIXTURES . 'Shared\BaseController has no effect: its fields are NOT protected by it. GraphQLite 9 refuses it. Put it on each method or property it is meant for.',
                self::subclassNotice('AdminOnly', 'ClassAccess\Invoice', 'Right'),
                self::subclassNotice('RequiresLogin', 'ClassAccess\Receipt', 'Logged'),
            ],
            function (): void {
                $schema = $this->createSchema('ClassAccess');

                $this->assertSame(
                    ['invoice' => ['total' => 10], 'receipt' => ['total' => 10]],
                    $this->query($schema, '{ invoice { total } receipt { total } }'),
                );
            },
        );
    }

    public function testAccessAttributeOnAnAnonymousController(): void
    {
        $controller = new #[Logged] class {
            #[Query]
            public function email(): string
            {
                return 'kate@example.com';
            }
        };

        // Built outside the closure, because its containers raise notices of their own.
        $fieldsBuilder = $this->getFieldsBuilder();

        $this->assertNotices(
            [
                '#[Logged] on class class@anonymous has no effect: its fields are NOT protected by it. GraphQLite 9 refuses it. Put it on each method or property it is meant for.',
            ],
            static fn () => $fieldsBuilder->getOperations($controller, Operation::Query),
        );
    }

    public function testDirectivesOnAnInterface(): void
    {
        $this->assertNotices(
            [
                'Directive #[Marked] on interface ' . self::FIXTURES . 'InterfaceDirective\Shape is ignored, and refused in GraphQLite 9. Remove it, or put it on the classes that implement the interface.',
                'Directive #[OneOf] on interface ' . self::FIXTURES . 'InterfaceDirective\Shape is ignored, and refused in GraphQLite 9. Remove it, or put it on the classes that implement the interface.',
            ],
            function (): void {
                $schema = $this->createSchema('InterfaceDirective');

                $this->assertSame(['shape' => ['area' => 4]], $this->query($schema, '{ shape { area } }'));
            },
        );
    }

    public function testAnInterfaceKeepsWorkingWithAnAttributeThatCannotBeLoaded(): void
    {
        // Built outside the closure, because its containers raise notices of their own.
        $typeGenerator = $this->getTypeGenerator();

        $this->assertNotices([], function () use ($typeGenerator): void {
            $type = $typeGenerator->mapAnnotatedObject(InterfaceWithBrokenAttribute::class);

            $this->assertSame('InterfaceWithBrokenAttribute', $type->name);
        });
    }

    public function testSourceFieldOnAMethodThatIsNotPublic(): void
    {
        $this->assertNotices(
            [
                '#[SourceField(name: "amount")] uses ' . self::FIXTURES . 'SourceFieldMethod\Ticket::total(), which is not public. GraphQLite 9 skips it. Make the method public, or name another one with sourceName.',
            ],
            function (): void {
                $schema = $this->createSchema('SourceFieldMethod');

                $this->assertSame(['ticket' => ['amount' => 10, 'fee' => 1]], $this->query($schema, '{ ticket { amount fee } }'));
            },
        );
    }

    /** @return iterable<string, array{object}> */
    public static function contextProvider(): iterable
    {
        yield 'Context' => [new Context()];
        yield 'any object' => [new stdClass()];
    }

    #[DataProvider('contextProvider')]
    public function testOneContextForSeveralOperations(object $context): void
    {
        $this->assertNotices(
            ['One GraphQL context object is used for several operations. GraphQLite 9 no longer resets it, and #[Prefetch] would mix their data. Give each operation its own: $config->setContext(static fn () => new Context()).'],
            function () use ($context): void {
                $schema = $this->createSchema('SharedContext');

                $this->assertSame(['track' => ['plays' => 1]], $this->query($schema, '{ track { plays } }', $context));
                $this->assertSame(['track' => ['likes' => 1, 'plays' => 1]], $this->query($schema, '{ track { likes plays } }', $context));
            },
        );
    }

    public function testContextThatMixesNothing(): void
    {
        $this->assertNotices([], function (): void {
            $schema = $this->createSchema('SharedContext');

            // Several prefetched fields in one operation
            $this->assertSame(
                ['track' => ['plays' => 1, 'likes' => 1], 'other' => ['plays' => 1]],
                $this->query($schema, '{ track { plays likes } other: track { plays } }', new Context()),
            );

            // No prefetched field in the second operation
            $context = new Context();
            $this->query($schema, '{ track { plays } }', $context);
            $this->query($schema, '{ track { title } }', $context);

            // The default of the PSR-15 builder, with two operations in each of two requests
            $builder = new Psr15GraphQLMiddlewareBuilder($schema);
            $builder->getConfig()->setQueryBatching(true);
            $middleware = $builder->createMiddleware();
            $handler = new class implements RequestHandlerInterface {
                public function handle(ServerRequestInterface $request): ResponseInterface
                {
                    return new TextResponse('not a GraphQL request');
                }
            };
            $request = new ServerRequest([], [], '/graphql', 'POST', 'php://memory', ['content-type' => 'application/json'], parsedBody: [
                ['query' => '{ track { plays } }'],
                ['query' => '{ track { plays likes } }'],
            ]);
            foreach (['first request', 'second request'] as $message) {
                $this->assertSame(
                    '[{"data":{"track":{"plays":1}}},{"data":{"track":{"plays":1,"likes":1}}}]',
                    (string) $middleware->process($request, $handler)->getBody(),
                    $message,
                );
            }
        });
    }

    public function testOneFieldFromTwoExtensionsOfAHandBuiltType(): void
    {
        $this->assertNotices(
            ['Field "shout" is added to type "Lamp" more than once. The last one is used now, the first one in GraphQLite 9. Keep it in one #[ExtendType] class, and register that class once.'],
            function (): void {
                $string = ['type' => Type::string(), 'resolve' => static fn (): string => 'own'];
                $schema = $this->createSchema('ExtendedTwice', static fn (SchemaFactory $factory) => $factory->addTypeMapper(
                    new StaticTypeMapper([Lamp::class => new ObjectType(['name' => 'Lamp', 'fields' => ['label' => $string, 'price' => $string]])]),
                ));

                // Which class comes last depends on the order the files are found in
                $this->assertSame(
                    ['lamp' => ['label' => 'own', 'price' => 'first', 'whisper' => 'second']],
                    $this->query($schema, '{ lamp { label price whisper } }'),
                );
            },
        );
    }

    public function testOneExtensionOfAHandBuiltTypeRegisteredTwice(): void
    {
        $register = static fn (SchemaFactory $factory) => $factory
            ->setFinder(new StaticClassFinder([LampController::class, FirstExtension::class]))
            ->addTypeMapper(new StaticTypeMapper([Lamp::class => new ObjectType(['name' => 'Lamp', 'fields' => ['label' => Type::string()]])]));

        $this->assertNotices(
            [
                'Field "price" is added to type "Lamp" more than once. The last one is used now, the first one in GraphQLite 9. Keep it in one #[ExtendType] class, and register that class once.',
                'Field "shout" is added to type "Lamp" more than once. The last one is used now, the first one in GraphQLite 9. Keep it in one #[ExtendType] class, and register that class once.',
            ],
            fn () => $this->createSchema('ExtendedTwice', static fn (SchemaFactory $factory) => $register($factory)
                ->addTypeMapperFactory(new StaticClassListTypeMapperFactory([FirstExtension::class]))),
        );
        $this->assertNotices([], fn () => $this->createSchema('ExtendedTwice', $register));
    }

    public function testExtensionOfAGeneratedPorpaginasType(): void
    {
        $this->assertNotices(
            [
                self::FIXTURES . 'PorpaginasExtension\ItemResultExtension extends the generated type "PorpaginasResult_Item", which GraphQLite 9 refuses. Return a class of your own with #[Type] that wraps the result, and put the field there.',
            ],
            function (): void {
                $note = new ObjectType(['name' => 'Note', 'fields' => ['text' => ['type' => Type::string(), 'resolve' => static fn (Note $note): string => $note->text]]]);
                $schema = $this->createSchema('PorpaginasExtension', static fn (SchemaFactory $factory) => $factory->addTypeMapper(
                    new StaticTypeMapper(notMappedTypes: [$note]),
                ));

                $this->assertSame(
                    ['items' => ['count' => 1, 'total' => 1], 'itemPage' => ['total' => 1], 'note' => ['text' => 'note', 'length' => 4]],
                    $this->query($schema, '{ items { count total } itemPage { total } note { text length } }'),
                );
            },
        );
    }

    public function testHandBuiltTypeOfAnIterableClassWithAnArray(): void
    {
        $playlist = self::FIXTURES . 'HandBuiltList\Models\Playlist';

        $this->assertNotices(
            [
                'A field returns ' . $playlist . ' together with an array and is published as a list. GraphQLite 9 publishes the type of ' . $playlist . '. To keep the list, set outputType, or write ' . $playlist . '<Item> in the docblock if the native return type is not nullable.',
            ],
            function (): void {
                $this->assertQueriesHaveTypes(['playlist' => '[Item!]!'], $this->createPlaylistSchema('WithArray'));
            },
        );
        $this->assertNotices([], function (): void {
            $this->assertQueriesHaveTypes(
                ['playlist' => 'Playlist!', 'asGeneric' => '[Item!]!', 'asOutputType' => '[Item!]!'],
                $this->createPlaylistSchema('Recommended'),
            );
        });
    }

    public function testObjectWithoutATypeForAnInterface(): void
    {
        $cache = new Psr16Cache(new ArrayAdapter());
        $query = '{ car { __typename wheels } truck { __typename wheels } boat { __typename } aircraft { __typename } }';

        foreach (['cold cache', 'warm cache'] as $message) {
            $this->assertNotices(
                [
                    self::FIXTURES . 'UntypedImplementation\Truck was returned for GraphQL interface "Vehicle" but has no GraphQL type, while other classes implementing it have one. GraphQLite 9 throws here. Add #[Type] to it.',
                ],
                function () use ($cache, $query): void {
                    $this->assertSame(
                        [
                            'car' => ['__typename' => 'Car', 'wheels' => 4],
                            'truck' => ['__typename' => 'VehicleImpl', 'wheels' => 6],
                            'boat' => ['__typename' => 'BoatImpl'],
                            'aircraft' => ['__typename' => 'AircraftImpl'],
                        ],
                        $this->query($this->createSchema('UntypedImplementation', cache: $cache, validate: false), $query),
                    );
                },
                $message,
            );
        }
    }

    public function testExtensionByTheNameOfATypeThatIsNotTheDefault(): void
    {
        $this->assertNotices(
            [
                self::FIXTURES . 'NamedTypeExtension\ContactSummaryExtension extends type "ContactSummary" by name, and its fields are also added to the default type of ' . self::FIXTURES . 'NamedTypeExtension\Contact. GraphQLite 9 only extends the named type. Declare the fields on the class that has the #[Type] of "ContactSummary" instead, and on an #[ExtendType(class: ...)] class as well if the default type needs them.',
            ],
            function (): void {
                $this->assertSame(
                    ['contact' => ['name' => 'Kate', 'phone' => '555', 'email' => 'kate@example.com'], 'contactSummary' => ['initial' => 'K', 'phone' => '555']],
                    $this->query($this->createSchema('NamedTypeExtension'), '{ contact { name phone email } contactSummary { initial phone } }'),
                );
            },
        );
        $this->assertNotices([], function (): void {
            $this->assertSame(
                ['contact' => ['name' => 'Kate', 'phone' => '555'], 'contactSummary' => ['initial' => 'K', 'phone' => '555']],
                $this->query($this->createSchema('NamedTypeExtensionReplaced'), '{ contact { name phone } contactSummary { initial phone } }'),
            );
        });
    }

    /** A changed file has every type with an extension mapped, which is no reason to repeat the notices of the other files */
    public function testAChangedExtensionRaisesOnlyItsOwnNotice(): void
    {
        $cache = new Psr16Cache(new ArrayAdapter());
        $build = fn (): Schema => $this->createSchema('TwoNamedTypeExtensions', static fn (SchemaFactory $factory) => $factory->devMode(), $cache);

        $this->assertCount(2, $this->collectDeprecations($build));
        $this->assertSame([], $this->collectDeprecations($build));

        foreach ([EmailExtension::class, PhoneExtension::class] as $changed) {
            $fileName = (string) (new ReflectionClass($changed))->getFileName();
            touch($fileName, (int) filemtime($fileName) + 1);

            $notices = $this->collectDeprecations($build);
            $this->assertCount(1, $notices);
            $this->assertStringStartsWith($changed . ' extends type "PersonSummary" by name', $notices[0]);
        }
    }

    public function testDocblockTypesAroundAnIterableClass(): void
    {
        $namespace = '\\' . self::FIXTURES . 'DocblockTypes\\';
        $controller = self::FIXTURES . 'DocblockTypes\ItemController';
        $inputAdvice = 'Keep one class, or one class and one array. The native type and the docblock are read together: if the native type already has the array, name only the class in the docblock. Write a native iterable|null as ?iterable.';

        $this->assertNotices(
            [
                'Parameter $list of ' . $controller . '::feedOrItemInput() has type ' . $namespace . 'InputList|' . $namespace . 'ItemInput and is published as "InputListInput". GraphQLite 9 refuses it as an input union. ' . $inputAdvice,
                'Parameter $list of ' . $controller . '::listAndDocblockList() has type ' . $namespace . 'InputList|array|' . $namespace . 'ItemInput[] and is published as "InputListInput". GraphQLite 9 refuses it as an input union. ' . $inputAdvice,
                'Parameter $list of ' . $controller . '::listAndIterableOrNull() has type \Traversable|array|' . $namespace . 'InputList and is published as "InputListInput". GraphQLite 9 refuses it as an input union. ' . $inputAdvice,
                'The return type ' . $namespace . 'Album|' . $namespace . 'LiveAlbum of ' . $controller . '::albumOrLiveAlbum() is published as "AlbumInterface", leaving out its other members. GraphQLite 9 publishes a union of all of them or refuses it. Return one type, or set outputType.',
                'The return type ' . $namespace . 'Feed|' . $namespace . 'DraftFeed of ' . $controller . '::feedOrDraftFeed() is published as "Feed", leaving out its other members. GraphQLite 9 publishes a union of all of them or refuses it. Return one type, or set outputType.',
                'The return type ' . $namespace . 'Feed|' . $namespace . 'Item of ' . $controller . '::feedOrItem() is published as "Feed", leaving out its other members. GraphQLite 9 publishes a union of all of them or refuses it. Return one type, or set outputType.',
                'The return type ' . $namespace . 'Feed|false of ' . $controller . '::feedOrFalse() is published as "Feed", leaving out its other members. GraphQLite 9 publishes a union of all of them or refuses it. Return one type, or set outputType.',
                'The return type ' . $namespace . 'ItemList|' . $namespace . 'Item[]|' . $namespace . 'Feed of ' . $controller . '::listOrFeed() is published as "[Item!]", leaving out its other members. GraphQLite 9 publishes a union of all of them or refuses it. Return one type, or set outputType.',
                $namespace . 'Page<' . $namespace . 'Item> is published as a list, but ' . self::FIXTURES . 'DocblockTypes\Page is not iterable. GraphQLite 9 publishes the type of the class. To keep the list, set outputType, or write Item[] and make the native type iterable or array.',
            ],
            function (): void {
                $this->assertQueriesHaveTypes([
                    'feedOrItem' => 'Feed!',
                    'feedOrFalse' => 'Feed!',
                    'listOrFeed' => '[Item!]!',
                    'page' => '[Item!]!',
                    'pageByDocblock' => '[Item!]!',
                    'feedOrItemInput' => 'Boolean!',
                    'listAndDocblockList' => 'Boolean!',
                    'listNamedOnly' => 'Boolean!',
                    'listAndIterableOrNull' => 'Boolean!',
                    'albumOrLiveAlbum' => 'AlbumInterface!',
                    'feedOrDraftFeed' => 'Feed!',
                    'feedOrLiveFeed' => 'Feed!',
                    'feedOrIterableOfItems' => 'Feed!',
                    'listOrIterableOfItems' => '[Item!]!',
                    'listAndNullableIterable' => 'Boolean!',
                    'listOrIterableOfInputs' => 'Boolean!',
                    'feedOfItems' => 'Feed',
                    'iterableFeed' => 'Feed!',
                    'iterableList' => '[Item!]!',
                    'feedByOutputType' => 'Feed',
                    'pageByOutputType' => '[Item!]!',
                    'arrayObject' => '[Item!]!',
                    'generator' => '[Item!]!',
                    'traversable' => '[Item!]!',
                    'genericList' => '[Item!]!',
                    'inputList' => 'Boolean!',
                ], $this->createSchema('DocblockTypes'));
            },
        );
    }

    public function testSubclassesOfTheOperationAttributes(): void
    {
        $this->assertNotices(
            [
                self::subclassNotice('ApiMutation', 'OperationSubclass\ApiController::dropSecret()', 'Mutation'),
                self::subclassNotice('ApiQuery', 'OperationSubclass\MixedController::extended()', 'Query'),
            ],
            function (): void {
                $schema = $this->createSchema('OperationSubclass');

                $this->assertQueriesHaveTypes(['plain' => 'String!', 'extended' => 'String!'], $schema);
                $this->assertArrayNotHasKey('dropSecret', $schema->getMutationType()?->getFields() ?? []);
            },
        );
    }

    public function testSubclassesOfTheOtherAttributes(): void
    {
        $this->assertNotices(
            [
                self::subclassNotice('ApiCost', 'AttributeSubclass\Publication', 'Cost'),
                self::subclassNotice('ApiDecorate', 'AttributeSubclass\BookFactory::decorateBook()', 'Decorate'),
                self::subclassNotice('ApiEnumType', 'AttributeSubclass\Genre', 'Type'),
                self::subclassNotice('ApiExtendType', 'AttributeSubclass\BookExtension', 'ExtendType'),
                self::subclassNotice('ApiFactory', 'AttributeSubclass\BookFactory::createBook()', 'Factory'),
                self::subclassNotice('ApiField', 'AttributeSubclass\Book::$title', 'Field'),
                self::subclassNotice('ApiInputType', 'AttributeSubclass\BookInput::setTitle($title)', 'UseInputType'),
                self::subclassNotice('ApiInput', 'AttributeSubclass\BookInput', 'Input'),
                self::subclassNotice('ApiSourceField', 'AttributeSubclass\Book', 'SourceField'),
                self::subclassNotice('ApiType', 'AttributeSubclass\Shelf', 'Type'),
                self::subclassNotice('RequiresLogin', 'AttributeSubclass\Book::price()', 'Logged'),
            ],
            function (): void {
                $schema = $this->createSchema('AttributeSubclass');

                // #[ApiType], #[ApiEnumType], #[ApiExtendType], #[ApiFactory] and #[ApiDecorate] are ignored, the others are read
                $this->assertEqualsCanonicalizing(['title', 'price', 'pages', 'chapters'], $schema->getType('Book')->getFieldNames());
                $this->assertArrayNotHasKey('Shelf', $schema->getTypeMap());
                $this->assertArrayNotHasKey('BookGenre', $schema->getTypeMap());
                $this->assertSame(
                    ['book' => ['price' => 10], 'genre' => 'Novel'],
                    $this->query($schema, '{ book { price } genre }'),
                );
                $answerToGuest = GraphQL::executeQuery($this->createSchema('AttributeSubclass', isLogged: false), '{ book { price } }', contextValue: new Context());
                $this->assertSame('You need to be logged to access this field', $answerToGuest->errors[0]->getMessage());
                $this->assertEquals(
                    ['title' => 'String', 'language' => 'String!'],
                    array_map(static fn ($field): string => $field->getType()->toString(), $schema->getType('BookInput')->getFields()),
                );
            },
        );
    }

    public function testAttributesOfMethodsAreNotLoadedForANotice(): void
    {
        $loaded = [];
        $autoloader = static function (string $className) use (&$loaded): void {
            $loaded[] = $className;
        };
        spl_autoload_register($autoloader, prepend: true);

        try {
            $expected = [self::subclassNotice('ApiQuery', 'OperationSubclass\MixedController::extended()', 'Query')];
            $this->assertNotices($expected, function (): void {
                $schema = $this->createSchema('OperationSubclass', static fn (SchemaFactory $factory) => $factory->setFinder(
                    new StaticClassFinder([MixedController::class, HelperWithBrokenAttribute::class]),
                ));

                $this->assertSame(['plain' => 'plain'], $this->query($schema, '{ plain }'));
            });
        } finally {
            spl_autoload_unregister($autoloader);
        }

        $this->assertNotContains(Broken::class, $loaded);
    }

    private static function subclassNotice(string $attribute, string $place, string $parent): string
    {
        $alternative = in_array($parent, ['Cost', 'Logged', 'Right'], true) ? ', or write an attribute of your own that a field middleware reads' : '';

        return '#[' . self::FIXTURES . 'Attributes\\' . $attribute . '] on ' . self::FIXTURES . $place . ' extends #[' . $parent . ']. GraphQLite 9 makes its attributes final, so PHP refuses to load this class there. Use #[' . $parent . '] itself' . $alternative . '.';
    }

    /** @param list<string> $expected In alphabetical order */
    private function assertNotices(array $expected, callable $run, string $message = ''): void
    {
        $notices = $this->collectDeprecations($run);
        sort($notices);

        $this->assertSame($expected, $notices, $message);
    }

    /** @param callable(SchemaFactory): mixed|null $configure */
    private function createSchema(
        string $namespace,
        callable|null $configure = null,
        CacheInterface|null $cache = null,
        ContainerInterface|null $container = null,
        bool $validate = true,
        bool $isLogged = true,
    ): Schema {
        $factory = (new SchemaFactory($cache ?? new Psr16Cache(new ArrayAdapter()), $container ?? new AutowiringContainer()))
            ->prodMode()
            ->addNamespace(self::FIXTURES . $namespace)
            ->setAuthenticationService(new class ($isLogged) implements AuthenticationServiceInterface {
                public function __construct(private readonly bool $isLogged)
                {
                }

                public function isLogged(): bool
                {
                    return $this->isLogged;
                }

                public function getUser(): object|null
                {
                    return null;
                }
            });
        if ($configure !== null) {
            $configure($factory);
        }

        $schema = $factory->createSchema();
        if ($validate) {
            $schema->assertValid();
        }

        return $schema;
    }

    private function createPlaylistSchema(string $controllers): Schema
    {
        return $this->createSchema('HandBuiltList\\' . $controllers, static function (SchemaFactory $factory): void {
            $playlist = new ObjectType(['name' => 'Playlist', 'fields' => ['title' => Type::string()]]);
            $factory->addNamespace(self::FIXTURES . 'HandBuiltList\Models');
            $factory->addTypeMapper(new StaticTypeMapper([Playlist::class => $playlist]));
        });
    }

    /** @return array<string, mixed> */
    private function query(Schema $schema, string $query, object|null $context = null): array
    {
        return GraphQL::executeQuery($schema, $query, contextValue: $context ?? new Context())
            ->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS)['data'];
    }

    /** @param array<string, string> $expected */
    private function assertQueriesHaveTypes(array $expected, Schema $schema): void
    {
        $this->assertEquals(
            $expected,
            array_map(static fn ($field): string => $field->getType()->toString(), $schema->getQueryType()->getFields()),
        );
    }
}
