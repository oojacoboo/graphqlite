<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\GraphQL;
use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Mappers\GlobExtendAnnotationsCache;
use TheCodingMachine\GraphQLite\Mappers\GlobExtendTypeMapperCache;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Models\Gadget;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Models\Machine;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Models\Robot;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Types\GadgetExtension;

use function array_column;
use function array_keys;
use function sort;
use function str_starts_with;
use function strstr;
use function strtoupper;

/** #[ExtendType] on a hand-built webonyx type registered with StaticTypeMapper. */
final class ExtendHandBuiltTypeTest extends TestCase
{
    private function buildSchema(ArrayAdapter $cache = new ArrayAdapter()): Schema
    {
        $factory = new SchemaFactory(new Psr16Cache($cache), new BasicAutoWiringContainer(new EmptyContainer()));
        $factory->prodMode();
        $factory->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\ExtendHandBuiltType');
        $name = ['type' => Type::nonNull(Type::string()), 'resolve' => static fn (Robot $robot): string => $robot->name];
        $typeMapper = new StaticTypeMapper(types: [
            Machine::class => new InterfaceType([
                'name' => 'Machine',
                'fields' => ['name' => $name],
                'resolveType' => static fn (): string => 'Robot',
            ]),
            Robot::class => new ObjectType([
                'name' => 'Robot',
                // The type the schema holds, which has the added fields
                'interfaces' => static function () use (&$typeMapper): array {
                    return [$typeMapper->mapNameToType('Machine')];
                },
                'fields' => [
                    'name' => $name,
                    'motto' => ['type' => Type::string(), 'resolve' => static fn (): string => 'own'],
                ],
            ]),
            Gadget::class => new ObjectType([
                'name' => 'Gadget',
                // Not for the added fields, which resolve their own arguments
                'argsMapper' => static fn (array $args): array => ['mapped' => $args],
                'fields' => [
                    'label' => Type::nonNull(Type::string()),
                    'loud' => [
                        'type' => Type::nonNull(Type::string()),
                        'resolve' => static fn (Gadget $gadget): string => strtoupper($gadget->label) . '!',
                    ],
                ],
            ]),
        ]);
        $factory->addTypeMapper($typeMapper);

        return $factory->createSchema();
    }

    /** @return array<string, mixed> */
    private function query(string $query): array
    {
        $result = GraphQL::executeQuery($this->buildSchema(), $query)->toArray();
        $this->assertSame([], $result['errors'] ?? []);

        return $result['data'];
    }

    public function testExtendedFieldIsQueryable(): void
    {
        $this->assertSame(['shout' => 'LAMP'], $this->query('{ gadget { shout } }')['gadget']);
    }

    public function testExtendedFieldWithArgument(): void
    {
        $this->assertSame(['repeat' => 'lamplamp'], $this->query('{ gadget { repeat(times: 2) } }')['gadget']);
    }

    public function testOriginalAndExtendedFieldsResolveTogether(): void
    {
        $data = $this->query('{ gadget { label loud shout } gadgets { label shout } }');

        $this->assertSame(['label' => 'lamp', 'loud' => 'LAMP!', 'shout' => 'LAMP'], $data['gadget']);
        $this->assertSame([
            ['label' => 'desk', 'shout' => 'DESK'],
            ['label' => 'chair', 'shout' => 'CHAIR'],
        ], $data['gadgets']);
    }

    public function testIntrospectionListsBothSetsOfFields(): void
    {
        $data = $this->query('{ __type(name: "Gadget") { fields { name } } }');

        $names = array_column($data['__type']['fields'], 'name');
        sort($names);
        $this->assertSame(['label', 'loud', 'repeat', 'shout'], $names);
    }

    public function testExtendedInterfaceIsQueryable(): void
    {
        $data = $this->query('{ machine { name wheels ... on Robot { motto } } __type(name: "Machine") { fields { name } possibleTypes { name } } }');

        $this->assertSame(['name' => 'Marvin', 'wheels' => 6, 'motto' => 'extended'], $data['machine']);
        $this->assertEqualsCanonicalizing(['name', 'wheels'], array_column($data['__type']['fields'], 'name'));
        $this->assertContains('Robot', array_column($data['__type']['possibleTypes'], 'name'));
    }

    public function testExtensionReplacesAFieldOfTheType(): void
    {
        $data = $this->query('{ machine { ... on Robot { motto } } __type(name: "Robot") { fields { name type { kind } } } }');

        $this->assertSame(['motto' => 'extended'], $data['machine']);
        $fields = array_column($data['__type']['fields'], 'type', 'name');
        $this->assertCount(3, $fields);
        $this->assertSame(['kind' => 'NON_NULL'], $fields['motto']);
    }

    public function testExtensionsAreNotReadFromTheCacheOf85(): void
    {
        $query = '{ __type(name: "Gadget") { fields { name } } }';
        $expected = GraphQL::executeQuery($this->buildSchema($cache = new ArrayAdapter()), $query)->toArray();

        // The entry of 8.5 has the extension without the class of the type
        $cacheOf85 = new ArrayAdapter();
        $extension = GadgetExtension::class;
        $extensions = new GlobExtendTypeMapperCache();
        $extensions->registerAnnotations($extension, new GlobExtendAnnotationsCache($extension, null, 'Gadget'));
        foreach (array_keys($cache->getValues()) as $key) {
            if (! str_starts_with($key, 'classToExtendAnnotations')) {
                continue;
            }

            (new Psr16Cache($cacheOf85))->set('classToExtendAnnotations' . strstr($key, '.'), $extensions);
        }
        $this->assertCount(1, $cacheOf85->getValues());

        $this->assertCount(4, $expected['data']['__type']['fields']);
        $this->assertSame($expected, GraphQL::executeQuery($this->buildSchema($cacheOf85), $query)->toArray());
    }

    public function testUnknownFieldIsStillRejected(): void
    {
        $result = GraphQL::executeQuery($this->buildSchema(), '{ gadget { nope } }')->toArray();

        $this->assertSame('Cannot query field "nope" on type "Gadget".', $result['errors'][0]['message']);
    }
}
