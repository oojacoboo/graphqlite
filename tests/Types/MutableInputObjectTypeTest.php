<?php

namespace TheCodingMachine\GraphQLite\Tests\Types;

use GraphQL\Type\Definition\Type;
use LogicException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use TheCodingMachine\GraphQLite\Types\MutableInputObjectType;
use TheCodingMachine\GraphQLite\Types\NoFieldsException;

use function array_keys;

class MutableInputObjectTypeTest extends TestCase
{
    /**
     * @var MutableInputObjectType
     */
    private $type;

    public function setUp(): void
    {
        $this->type = new MutableInputObjectType([
            'name'    => 'TestObject',
            'fields'  => [
                'test'   => Type::string(),
            ],
        ]);
    }

    public function testGetStatus(): void
    {
        $this->assertSame(MutableInputObjectType::STATUS_PENDING, $this->type->getStatus());
        $this->type->freeze();
        $this->assertSame(MutableInputObjectType::STATUS_FROZEN, $this->type->getStatus());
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

    public function testGetField(): void
    {
        $this->type->freeze();
        $this->assertSame(Type::string(), $this->type->getField('test')->getType());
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
        $type = new MutableInputObjectType([
            'name'    => 'TestObject',
            'fields'  => [],
        ]);
        $type->freeze();
        $this->expectException(NoFieldsException::class);
        $this->expectExceptionMessage('The GraphQL object type "TestObject" has no fields defined. Please check that some fields are defined (using the #[Field] attribute). If some fields are defined, please check that at least one is visible to the current user.');
        $type->getFields();
    }

    public function testTheLastOfTwoAddedFieldsWins(): void
    {
        $this->type->addFields(static fn () => ['added' => Type::int(), 'test' => Type::int()]);
        $this->type->addFields(static fn () => ['added' => ['type' => Type::boolean()]]);
        $this->type->freeze();

        $this->assertSame(['test', 'added'], array_keys($this->type->getFields()));
        $this->assertSame(Type::int(), $this->type->getField('test')->getType());
        $this->assertSame(Type::boolean(), $this->type->getField('added')->getType());
    }

    public function testEveryLookupSeesAnAddedField(): void
    {
        $this->type->addFields(static fn () => ['added' => Type::int()]);
        $this->type->freeze();

        $this->assertTrue($this->type->hasField('added'));
        $this->assertSame(Type::int(), $this->type->findField('added')?->getType());
        $this->assertSame(Type::int(), $this->type->getField('added')->getType());
    }

    public function testHasFieldError(): void
    {
        $this->expectException(RuntimeException::class);
        $this->type->hasField('test');
    }

    public function testFindFieldError(): void
    {
        $this->expectException(RuntimeException::class);
        $this->type->findField('test');
    }

    public function testAOneOfInputHasNoDefaultValues(): void
    {
        $type = new MutableInputObjectType([
            'name' => 'TestObject',
            'isOneOf' => true,
            'fields' => ['test' => ['type' => Type::string(), 'defaultValue' => null]],
        ]);
        $type->addFields(static fn () => ['added' => ['type' => Type::int(), 'defaultValue' => 5]]);
        $type->freeze();

        foreach ($type->getFields() as $field) {
            $this->assertFalse($field->defaultValueExists());
            $this->assertNull($field->defaultValue);
        }

        $type->assertValid();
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

        $this->assertSame(['test', 'added'], array_keys($this->type->getFields()));
        $this->assertSame(Type::int(), $this->type->getField('test')->getType());
    }
}
