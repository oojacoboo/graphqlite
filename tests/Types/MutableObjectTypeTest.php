<?php

namespace TheCodingMachine\GraphQLite\Tests\Types;

use Closure;
use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\Type;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;
use TheCodingMachine\GraphQLite\Mappers\DuplicateMappingException;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\NoFieldsException;

use function array_keys;

class MutableObjectTypeTest extends TestCase
{
    /**
     * @var MutableObjectType
     */
    private $type;

    public function setUp(): void
    {
        $this->type = new MutableObjectType([
            'name'    => 'TestObject',
            'fields'  => [
                'test'   => Type::string(),
            ],
        ]);
    }

    public function testGetStatus(): void
    {
        $this->assertSame(MutableObjectType::STATUS_PENDING, $this->type->getStatus());
        $this->type->freeze();
        $this->assertSame(MutableObjectType::STATUS_FROZEN, $this->type->getStatus());
    }

    public function testAddFields(): void
    {
        $this->type->addFields(function() {
            return [
                'test'   => Type::int(),
                'test2'   => Type::string(),
            ];
        });
        $this->type->addFields(function() {
            return [
                'test3'   => Type::int(),
            ];
        });
        $this->type->freeze();
        $fields = $this->type->getFields();
        $this->assertCount(3, $fields);
        $this->assertArrayHasKey('test', $fields);
        $this->assertSame(Type::int(), $fields['test']->getType());
    }

    public function testAddedFieldsKeepConfigFields(): void
    {
        $this->type->addFields(static fn () => ['added' => Type::int()]);
        $this->type->freeze();

        $this->assertSame(['test', 'added'], array_keys($this->type->getFields()));
        $this->assertSame(['test', 'added'], $this->type->getFieldNames());
        $this->assertTrue($this->type->hasField('test'));
        $this->assertTrue($this->type->hasField('added'));
        $this->assertSame(Type::string(), $this->type->findField('test')?->getType());
        $this->assertSame(Type::int(), $this->type->findField('added')?->getType());
    }

    public function testInterfaceAddedFieldsKeepConfigFields(): void
    {
        $type = new MutableInterfaceType([
            'name'   => 'TestInterface',
            'fields' => ['test' => Type::string()],
        ]);
        $type->addFields(static fn () => ['added' => Type::int()]);
        $type->freeze();

        $this->assertSame(['test', 'added'], array_keys($type->getFields()));
        $this->assertSame(Type::string(), $type->getField('test')->getType());
        $this->assertSame(Type::int(), $type->getField('added')->getType());
    }

    public function testHasField(): void
    {
        $this->type->freeze();
        $this->assertTrue($this->type->hasField('test'));
    }

    public function testGetField(): void
    {
        $this->type->freeze();
        $this->assertSame(Type::string(), $this->type->getField('test')->getType());
    }

    public function testHasFieldError(): void
    {
        $this->expectException(RuntimeException::class);
        $this->type->hasField('test');
    }

    public function testGetFieldError(): void
    {
        $this->expectException(RuntimeException::class);
        $this->type->getField('test');
    }

    public function testGetFieldsError(): void
    {
        $this->expectException(RuntimeException::class);
        $this->type->getFields();
    }

    public function testAddFieldsError(): void
    {
        $this->type->freeze();
        $this->expectException(RuntimeException::class);
        $this->type->addFields(function() {});
    }

    public function testNoFieldsType(): void
    {
        $type = new MutableObjectType([
            'name'    => 'TestObject',
            'fields'  => [],
        ]);
        $type->freeze();
        $this->expectException(NoFieldsException::class);
        $this->expectExceptionMessage('The GraphQL object type "TestObject" has no fields defined. Please check that some fields are defined (using the #[Field] attribute). If some fields are defined, please check that at least one is visible to the current user.');
        $type->getFields();
    }

    public function testOnlyInvisibleFields(): void
    {
        $type = new MutableObjectType([
            'name'   => 'TestObject',
            'fields' => ['secret' => ['type' => Type::string(), 'visible' => static fn (): bool => false]],
        ]);
        $type->freeze();

        $this->assertSame(['secret'], array_keys($type->getFields()));
        $this->assertSame([], $type->getVisibleFields());
    }

    public function testGetInterfacesOfASubclassCanAskImplementsInterface(): void
    {
        $node = new InterfaceType(['name' => 'Node', 'fields' => ['id' => Type::id()]]);
        $named = new InterfaceType(['name' => 'Named', 'fields' => ['name' => Type::string()]]);
        $type = new class (['name' => 'Product', 'fields' => ['id' => Type::id()], 'interfaces' => [$named]], $node) extends MutableObjectType {
            private int $calls = 0;

            /** @param array<string, mixed> $config */
            public function __construct(array $config, private readonly InterfaceType $node)
            {
                parent::__construct($config);
            }

            /** @return array<int, InterfaceType> */
            public function getInterfaces(): array
            {
                if (++$this->calls > 5) {
                    throw new RuntimeException('implementsInterface() calls the overridden getInterfaces().');
                }

                return $this->implementsInterface($this->node)
                    ? parent::getInterfaces()
                    : [...parent::getInterfaces(), $this->node];
            }
        };

        $this->assertSame([$named, $node], $type->getInterfaces());
        $this->assertTrue($type->implementsInterface($named));
        $this->assertFalse($type->implementsInterface($node));
    }

    public function testAnAddedFieldTakesThePlaceOfAConfigField(): void
    {
        $type = new MutableObjectType(['name' => 'TestObject', 'fields' => ['first' => Type::string(), 'second' => Type::string()]]);
        $type->addFields(static fn () => ['third' => Type::int(), 'first' => Type::int()]);
        $type->freeze();

        $this->assertSame(['first', 'second', 'third'], array_keys($type->getFields()));
        $this->assertSame(Type::int(), $type->getField('first')->getType());
        $this->assertSame(Type::int(), $type->findField('first')?->getType());
    }

    public function testTwoAddedFieldsOfOneNameAreRefused(): void
    {
        $this->type->addFields(static fn () => ['added' => Type::int()]);
        $this->type->addFields(static fn () => ['added' => Type::boolean()], stdClass::class);
        $this->type->freeze();

        // The second time as well, or a worker would serve one of the two
        foreach (['first', 'second'] as $time) {
            try {
                $this->type->getField('test');
                $this->fail('The type was used the ' . $time . ' time');
            } catch (DuplicateMappingException $e) {
                $this->assertSame("The field 'added' is added to the type 'TestObject' twice: by a call to addFields() and by class 'stdClass'. Declare it in one place, with the attributes that guard it.", $e->getMessage());
            }
        }
    }

    public function testOneExtensionClassAddsItsFieldsOnce(): void
    {
        $this->type->addFields(static fn () => ['added' => Type::int()], stdClass::class);
        $this->type->addFields(static fn () => ['added' => Type::boolean()], stdClass::class);
        $this->type->freeze();

        $this->assertSame(Type::int(), $this->type->getField('added')->getType());
    }

    /** @param Closure(MutableObjectType): mixed $read */
    #[DataProvider('fieldReaderProvider')]
    public function testReadingFieldsOfAPendingTypeIsRefused(Closure $read): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('You must freeze() the MutableObjectType, ' . stdClass::class . ', before fetching its fields.');
        $read(new MutableObjectType(['name' => 'TestObject', 'fields' => ['test' => Type::string()]], stdClass::class));
    }

    /** @return iterable<string, array{Closure(MutableObjectType): mixed}> */
    public static function fieldReaderProvider(): iterable
    {
        yield 'getField' => [static fn (MutableObjectType $type) => $type->getField('test')];
        yield 'findField' => [static fn (MutableObjectType $type) => $type->findField('test')];
        yield 'hasField' => [static fn (MutableObjectType $type) => $type->hasField('test')];
        yield 'getFields' => [static fn (MutableObjectType $type) => $type->getFields()];
        yield 'getFieldNames' => [static fn (MutableObjectType $type) => $type->getFieldNames()];
        yield 'getVisibleFields' => [static fn (MutableObjectType $type) => $type->getVisibleFields()];
    }

    public function testInvisibleAddedFieldsAreLeftOut(): void
    {
        $secret = ['type' => Type::string(), 'visible' => static fn (): bool => false];
        $this->type->addFields(static fn () => ['secret' => $secret]);
        $this->type->freeze();

        $this->assertSame(['test', 'secret'], array_keys($this->type->getFields()));
        $this->assertSame(['test'], array_keys($this->type->getVisibleFields()));
        $this->assertSame(['test'], $this->type->getFieldNames());

        $type = new MutableObjectType(['name' => 'TestObject', 'fields' => []]);
        $type->addFields(static fn () => ['secret' => $secret]);
        $type->freeze();

        $this->assertSame(['secret'], array_keys($type->getFields()));
        $this->assertSame([], $type->getVisibleFields());
        $this->assertSame([], $type->getFieldNames());
    }

    public function testFieldsAreCompleteAfterAFailure(): void
    {
        $failures = 1;
        $this->type->addFields(static fn () => ['added' => Type::int()]);
        $this->type->addFields(static function () use (&$failures): array {
            return $failures-- > 0 ? throw new LogicException('First time') : ['test' => Type::int()];
        });
        $this->type->freeze();

        try {
            $this->type->getFields();
            $this->fail('The failure was swallowed');
        } catch (LogicException) {
        }

        // Not the config field that the added one replaces
        $this->assertSame(Type::int(), $this->type->findField('test')?->getType());
        $this->assertSame(['test', 'added'], array_keys($this->type->getFields()));
    }

    public function testAFieldThatIsBuiltMayReadTheFieldsOfItsType(): void
    {
        $this->type->addFields(function (): array {
            return ['added' => $this->type->getField('test')->getType()];
        });
        $this->type->freeze();

        $this->assertSame(Type::string(), $this->type->getField('added')->getType());
    }
}
