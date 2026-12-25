<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\Error\DebugFlag;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use RuntimeException;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Mappers\GlobExtendTypeMapperCache;
use TheCodingMachine\GraphQLite\Mappers\StaticClassListTypeMapperFactory;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\LazyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Models\Gadget;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Models\Machine;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Models\Robot;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Types\WorkshopExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendListedType\WorkshopType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;

use function array_column;
use function array_keys;
use function sort;
use function strstr;
use function strtoupper;

/** #[ExtendType] on a hand-built webonyx type registered with StaticTypeMapper. */
final class ExtendHandBuiltTypeTest extends TestCase
{
    private function buildSchema(ArrayAdapter $cache = new ArrayAdapter(), bool $devMode = false, ContainerInterface $container = new EmptyContainer(), bool $listWorkshop = false): Schema
    {
        $factory = new SchemaFactory(new Psr16Cache($cache), new BasicAutoWiringContainer($container));
        $factory->devMode($devMode);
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
        ], notMappedTypes: $listWorkshop ? [] : [
            new MutableObjectType([
                'name' => 'Workshop',
                'fields' => ['label' => Type::nonNull(Type::string())],
            ]),
        ]);
        $factory->addTypeMapper($typeMapper);
        if ($listWorkshop) {
            $factory->addTypeMapperFactory(new StaticClassListTypeMapperFactory([WorkshopType::class]));
        }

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
        $this->assertSame([['name' => 'Robot']], $data['__type']['possibleTypes']);
    }

    public function testExtensionReplacesAFieldOfTheType(): void
    {
        $data = $this->query('{ machine { ... on Robot { motto } } __type(name: "Robot") { fields { name type { kind } } } }');

        $this->assertSame(['motto' => 'extended'], $data['machine']);
        $fields = array_column($data['__type']['fields'], 'type', 'name');
        $this->assertCount(3, $fields);
        $this->assertSame(['kind' => 'NON_NULL'], $fields['motto']);
    }

    public function testTypeWithoutAClassIsExtendedByItsName(): void
    {
        $this->assertSame(['label' => 'lamp', 'motto' => 'We mend every lamp'], $this->query('{ workshop { label motto } }')['workshop']);
    }

    /** The check that the target of an extension exists does not make the extension */
    #[TestWith([true])]
    #[TestWith([false])]
    public function testExtensionThatFailsDoesNotReachOtherTypes(bool $devMode): void
    {
        $cache = new ArrayAdapter();
        $container = new LazyContainer([WorkshopExtension::class => static fn () => throw new RuntimeException('The extension is down')]);

        foreach (['cold', 'warm'] as $state) {
            $result = GraphQL::executeQuery($this->buildSchema($cache, $devMode, $container), '{ gadget { label } }')->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS);
            $this->assertSame(['data' => ['gadget' => ['label' => 'lamp']]], $result, 'With a ' . $state . ' cache');
        }

        $this->expectExceptionMessage('The extension is down');
        GraphQL::executeQuery($this->buildSchema($cache, $devMode, $container), '{ workshop { label } }')->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS);
    }

    /** The check that the target of an extension exists does not make the class another type mapper found it in */
    #[TestWith([true])]
    #[TestWith([false])]
    public function testTargetThatFailsDoesNotReachOtherTypes(bool $devMode): void
    {
        $cache = new ArrayAdapter();
        $container = new LazyContainer([WorkshopType::class => static fn () => throw new RuntimeException('The target is down')]);

        foreach (['cold', 'warm'] as $state) {
            $result = GraphQL::executeQuery($this->buildSchema($cache, $devMode, $container, listWorkshop: true), '{ gadget { label } }')->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS);
            $this->assertSame(['data' => ['gadget' => ['label' => 'lamp']]], $result, 'With a ' . $state . ' cache');
        }

        $result = GraphQL::executeQuery($this->buildSchema($cache, $devMode, listWorkshop: true), '{ workshop { label motto } }')->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS);
        $this->assertSame(['data' => ['workshop' => ['label' => 'lamp', 'motto' => 'We mend every lamp']]], $result);

        $this->expectExceptionMessage('The target is down');
        GraphQL::executeQuery($this->buildSchema($cache, $devMode, $container, listWorkshop: true), '{ workshop { label } }')->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS);
    }

    public function testExtensionsAreNotReadFromTheCacheOf8(): void
    {
        $query = '{ __type(name: "Gadget") { fields { name } } }';
        $expected = GraphQL::executeQuery($this->buildSchema($cache = new ArrayAdapter()), $query)->toArray();

        $cacheOf8 = new ArrayAdapter();
        foreach (array_keys($cache->getValues()) as $key) {
            $scanKey = strstr($key, 'typeExtensions.');
            if ($scanKey === false) {
                continue;
            }

            // Without the prefix, which 8 did not have
            foreach (['classToExtendAnnotations', 'classToExtendAnnotationsWithClass'] as $keyOf8) {
                (new Psr16Cache($cacheOf8))->set($keyOf8 . strstr($scanKey, '.'), GlobExtendTypeMapperCache::fromAnnotations([]));
            }
        }
        $this->assertCount(2, $cacheOf8->getValues());

        $this->assertCount(4, $expected['data']['__type']['fields']);
        $this->assertSame($expected, GraphQL::executeQuery($this->buildSchema($cacheOf8), $query)->toArray());
    }

    public function testUnknownFieldIsStillRejected(): void
    {
        $result = GraphQL::executeQuery($this->buildSchema(), '{ gadget { nope } }')->toArray();

        $this->assertSame('Cannot query field "nope" on type "Gadget".', $result['errors'][0]['message']);
    }
}
