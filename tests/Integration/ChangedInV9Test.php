<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\Error\DebugFlag;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\SimpleCache\CacheInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Context\Context;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\Mappers\StaticClassListTypeMapperFactory;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\Broken;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\ExtendedTwice\FirstExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\ExtendedTwice\Lamp;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\ExtendedTwice\LampController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\ExtendedTwice\SecondExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\HandBuiltList\Models\Playlist;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\OperationSubclass\ApiControllerOutsideContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\OperationSubclass\HelperWithBrokenAttribute;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\OperationSubclass\MixedController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\PorpaginasExtension\Note;

use function array_map;
use function basename;
use function class_exists;
use function glob;
use function sort;
use function spl_autoload_register;
use function spl_autoload_unregister;

/**
 * Code that raises no error in 8.x but means something else in GraphQLite 9
 *
 * Each fixture namespace also holds the nearest forms that mean the same in both, so the exact list of notices shows
 * that these stay silent.
 */
final class ChangedInV9Test extends TestCase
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

    /** @param list<class-string> $extensions In the order they are found */
    #[TestWith([[FirstExtension::class, SecondExtension::class], 'first'])]
    #[TestWith([[SecondExtension::class, FirstExtension::class], 'second'])]
    public function testOneFieldFromTwoExtensionsOfAHandBuiltType(array $extensions, string $winner): void
    {
        $this->assertNotices([], function () use ($extensions, $winner): void {
            $schema = $this->createLampSchema($extensions);

            $this->assertSame(
                ['lamp' => ['label' => 'own', 'price' => 'first', 'shout' => $winner, 'whisper' => 'second']],
                $this->query($schema, '{ lamp { label price shout whisper } }'),
            );
        });
    }

    public function testOneExtensionOfAHandBuiltTypeRegisteredTwice(): void
    {
        $this->assertNotices([], function (): void {
            $schema = $this->createLampSchema([FirstExtension::class], static fn (SchemaFactory $factory) => $factory
                ->addTypeMapperFactory(new StaticClassListTypeMapperFactory([FirstExtension::class])));

            $this->assertSame(['label', 'price', 'shout'], $schema->getType('Lamp')->getFieldNames());
            $this->assertSame(['lamp' => ['price' => 'first', 'shout' => 'first']], $this->query($schema, '{ lamp { price shout } }'));
        });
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
                'A field returns ' . $playlist . ' together with an array and is published as a list. GraphQLite 9 publishes the type of ' . $playlist . '. To keep the list, write ' . $playlist . '<Item> in the docblock or set outputType.',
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

    public function testDocblockTypesAroundAnIterableClass(): void
    {
        $namespace = '\\' . self::FIXTURES . 'DocblockTypes\\';
        $controller = self::FIXTURES . 'DocblockTypes\ItemController';
        $inputAdvice = 'Keep one class, or one class and one array. The native type and the docblock are read together: if the native type already has the array, name only the class in the docblock.';

        $this->assertNotices(
            [
                'Parameter $list of ' . $controller . '::feedOrItemInput() has type ' . $namespace . 'InputList|' . $namespace . 'ItemInput and is published as "InputListInput". GraphQLite 9 refuses it as an input union. ' . $inputAdvice,
                'Parameter $list of ' . $controller . '::listAndDocblockList() has type ' . $namespace . 'InputList|array|' . $namespace . 'ItemInput[] and is published as "InputListInput". GraphQLite 9 refuses it as an input union. ' . $inputAdvice,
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

    public function testControllerWithOnlySubclassesOfTheOperationAttributes(): void
    {
        $this->assertNotices(
            [
                self::FIXTURES . 'OperationSubclass\ApiController is not in the schema because its operations use subclasses of #[Query], #[Mutation] or #[Subscription]. GraphQLite 9 publishes it. Check its access rules before you upgrade.',
            ],
            function (): void {
                $container = new class implements ContainerInterface {
                    private AutowiringContainer $container;

                    public function __construct()
                    {
                        $this->container = new AutowiringContainer();
                    }

                    public function get(string $id): object
                    {
                        return $this->container->get($id);
                    }

                    public function has(string $id): bool
                    {
                        return $id !== ApiControllerOutsideContainer::class && $this->container->has($id);
                    }
                };

                $this->assertQueriesHaveTypes(
                    ['plain' => 'String!', 'extended' => 'String!'],
                    $this->createSchema('OperationSubclass', container: $container),
                );
            },
        );
    }

    public function testSubclassesOfTheOtherAttributes(): void
    {
        $this->assertNotices(
            [
                '#[ApiDecorate] on ' . self::FIXTURES . 'AttributeSubclass\BookFactory::decorateBook() extends #[Decorate] and is ignored. GraphQLite 9 reads it, so types may appear in the schema. Compare the printed schema when you upgrade, or stop extending the attribute.',
                '#[ApiExtendType] on ' . self::FIXTURES . 'AttributeSubclass\BookExtension extends #[ExtendType] and is ignored. GraphQLite 9 reads it, so types may appear in the schema. Compare the printed schema when you upgrade, or stop extending the attribute.',
                '#[ApiFactory] on ' . self::FIXTURES . 'AttributeSubclass\BookFactory::createBook() extends #[Factory] and is ignored. GraphQLite 9 reads it, so types may appear in the schema. Compare the printed schema when you upgrade, or stop extending the attribute.',
                '#[ApiInputType] on parameter $title of ' . self::FIXTURES . 'AttributeSubclass\BookInput::setTitle() extends #[UseInputType] and names a type that is not null, but the field is published as optional because the parameter has a default. GraphQLite 9 publishes the type as named, so the field becomes required. Name the type without "!" to keep it optional.',
                '#[ApiType] on ' . self::FIXTURES . 'AttributeSubclass\Shelf extends #[Type] and is ignored. GraphQLite 9 reads it, so types may appear in the schema. Compare the printed schema when you upgrade, or stop extending the attribute.',
            ],
            function (): void {
                $schema = $this->createSchema('AttributeSubclass');

                $this->assertSame(['title'], $schema->getType('Book')->getFieldNames());
                $this->assertArrayNotHasKey('Shelf', $schema->getTypeMap());
                $this->assertEquals(
                    ['title' => 'String', 'subtitle' => 'String', 'genre' => 'String!', 'language' => 'String!'],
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
            $this->assertNotices([], function (): void {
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
    ): Schema {
        $factory = (new SchemaFactory($cache ?? new Psr16Cache(new ArrayAdapter()), $container ?? new AutowiringContainer()))
            ->prodMode()
            ->addNamespace(self::FIXTURES . $namespace)
            ->setAuthenticationService(new class implements AuthenticationServiceInterface {
                public function isLogged(): bool
                {
                    return true;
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

    /**
     * @param list<class-string> $extensions
     * @param callable(SchemaFactory): mixed|null $configure
     */
    private function createLampSchema(array $extensions, callable|null $configure = null): Schema
    {
        return $this->createSchema('ExtendedTwice', static function (SchemaFactory $factory) use ($extensions, $configure): void {
            $string = ['type' => Type::string(), 'resolve' => static fn (): string => 'own'];
            $factory->setFinder(new StaticClassFinder([LampController::class, ...$extensions]));
            $factory->addTypeMapper(new StaticTypeMapper([Lamp::class => new ObjectType(['name' => 'Lamp', 'fields' => ['label' => $string, 'price' => $string]])]));
            if ($configure !== null) {
                $configure($factory);
            }
        });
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
    private function query(Schema $schema, string $query): array
    {
        return GraphQL::executeQuery($schema, $query, contextValue: new Context())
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
