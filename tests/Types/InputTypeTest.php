<?php

namespace TheCodingMachine\GraphQLite\Tests\Types;

use DateTime;
use DateTimeImmutable;
use GraphQL\Type\Definition\IntType;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\StringType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;
use Psr\Container\ContainerInterface;
use TheCodingMachine\GraphQLite\Tests\AbstractQueryProvider;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\FailedResolvingInputType;
use TheCodingMachine\GraphQLite\Security\AuthorizationServiceInterface;
use TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputTypes\Inputs\Capital;
use TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputTypes\Inputs\Employee;
use TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputTypes\Inputs\Harbor;
use TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputTypes\Inputs\Puppy;
use TheCodingMachine\GraphQLite\Tests\Fixtures\InputFields\BookInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs\CircularInputA;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs\CircularInputB;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs\FooBar;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs\InputCountingSetterCalls;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs\InputInterface;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs\InputWithSetter;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs\TestConstructorAndProperties;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs\TestConstructorPromotedProperties;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs\TestOnlyConstruct;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs\TypedFooBar;
use TheCodingMachine\GraphQLite\Types\InputType;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputInterface;
use TheCodingMachine\GraphQLite\Undefined;

use function array_keys;

class InputTypeTest extends AbstractQueryProvider
{
    public function testInputConfiguredCorrectly(): void
    {
        $input = new InputType(FooBar::class, 'FooBarInput', 'Test', $this->getFieldsBuilder());
        $input->freeze();

        $this->assertEquals('FooBarInput', $input->config['name']);
        $this->assertEquals('Test', $input->config['description']);

        $fields = $input->getFields();
        $this->assertCount(2, $fields);

        $this->assertEquals('foo', $fields['foo']->config['name']);
        $this->assertEquals('Foo description.', $fields['foo']->config['description']);
        $this->assertArrayNotHasKey('defaultValue', $fields['foo']->config);
        $this->assertInstanceOf(NonNull::class, $fields['foo']->getType());
        $this->assertInstanceOf(StringType::class, $fields['foo']->getType()->getWrappedType());

        $this->assertEquals('bar', $fields['bar']->config['name']);
        $this->assertEquals('Bar comment.', $fields['bar']->config['description']);
        $this->assertEquals('bar', $fields['bar']->config['defaultValue']);
        $this->assertNotInstanceOf(NonNull::class, $fields['bar']->getType());
    }

    public function testInputConfiguredCorrectlyWithTypedProperties(): void
    {
        $input = new InputType(TypedFooBar::class, 'TypedFooBarInput', 'Test', $this->getFieldsBuilder());
        $input->freeze();

        $fields = $input->getFields();
        $this->assertCount(2, $fields);

        $this->assertEquals('foo', $fields['foo']->config['name']);
        $this->assertArrayNotHasKey('defaultValue', $fields['foo']->config);
        $this->assertInstanceOf(NonNull::class, $fields['foo']->getType());
        $this->assertInstanceOf(StringType::class, $fields['foo']->getType()->getWrappedType());

        $this->assertEquals('bar', $fields['bar']->config['name']);
        $this->assertEquals(10, $fields['bar']->config['defaultValue']);
        $this->assertInstanceOf(IntType::class, $fields['bar']->getType());
    }

    public function testSecondInputConfiguredCorrectly(): void
    {
        $input = new InputType(FooBar::class, 'FooBarUpdateInput', 'Test', $this->getFieldsBuilder());
        $input->freeze();

        $this->assertEquals('FooBarUpdateInput', $input->config['name']);
        $this->assertEquals('Test', $input->config['description']);

        $fields = $input->getFields();
        $this->assertCount(3, $fields);

        $this->assertEquals('foo', $fields['foo']->config['name']);
        $this->assertEquals('Foo description.', $fields['foo']->config['description']);
        $this->assertArrayNotHasKey('defaultValue', $fields['foo']->config);
        $this->assertInstanceOf(StringType::class, $fields['foo']->getType());

        $this->assertEquals('bar', $fields['bar']->config['name']);
        $this->assertEquals('Bar comment.', $fields['bar']->config['description']);
        $this->assertSame('bar', $fields['bar']->config['defaultValue']);

        $this->assertEquals('timestamp', $fields['timestamp']->config['name']);
        $this->assertEquals('', $fields['timestamp']->config['description']);
        $this->assertArrayHasKey('defaultValue', $fields['timestamp']->config);
        $this->assertNull($fields['timestamp']->config['defaultValue']);
    }

    public function testPassingInterfaceName(): void
    {
        $this->expectException(FailedResolvingInputType::class);
        $this->expectExceptionMessage("Class 'TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs\InputInterface' annotated with #[Input] must be instantiable.");

        new InputType(InputInterface::class, 'TestInput', null, $this->getFieldsBuilder());
    }

    public function testInputCannotBeDecorator(): void
    {
        $this->expectException(FailedResolvingInputType::class);
        $this->expectExceptionMessage("Input type 'TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs\FooBar' cannot be a decorator.");

        $input = new InputType(FooBar::class, 'FooBarInput', null, $this->getFieldsBuilder());
        $input->decorate(function () {});
    }

    public function testResolvesCorrectlyWithRequiredConstructParam(): void
    {
        $input = new InputType(FooBar::class, 'FooBarInput', null, $this->getFieldsBuilder());
        $input->freeze();
        $fields = $input->getFields();
        $args = ['foo' => 'Foo'];
        $resolveInfo = $this->createMock(ResolveInfo::class);
        $result = $input->resolve(null, $args, [], $resolveInfo);

        $this->assertSame([
            'foo' => 'Foo',
            'bar' => 'test',
            'date' => null,
        ], (array) $result);
    }

    public function testResolvesCorrectlyWithOnlyConstruct(): void
    {
        $input = new InputType(TestOnlyConstruct::class, 'TestOnlyConstructInput', null, $this->getFieldsBuilder());
        $input->freeze();
        $fields = $input->getFields();
        $args = [
            'baz' => false,
            'foo' => 'Foo',
            'bar' => 200,
        ];

        $resolveInfo = $this->createMock(ResolveInfo::class);

        /** @var TestOnlyConstruct $result */
        $result = $input->resolve(null, $args, [], $resolveInfo);

        $this->assertEquals(false, $result->getBaz());
        $this->assertEquals('Foo', $result->getFoo());
        $this->assertEquals(200, $result->getBar());
    }

    #[Group('PR-466')]
    public function testResolvesCorrectlyWithConstructorAndProperties(): void
    {
        $input = new InputType(
            TestConstructorAndProperties::class,
            'TestConstructorAndPropertiesInput',
            null,
            $this->getFieldsBuilder(),
        );
        $input->freeze();
        $fields = $input->getFields();

        $date = new DateTimeImmutable("2022-05-02T04:42:30Z");

        $args = [
            'date' => $date,
            'foo' => 'Foo',
            'bar' => 200,
        ];

        $resolveInfo = $this->createMock(ResolveInfo::class);

        /** @var TestConstructorAndProperties $result */
        $result = $input->resolve(null, $args, [], $resolveInfo);

        $this->assertEquals(new DateTime("2022-05-02T04:42:30Z"), $result->getDate());
        $this->assertEquals('Foo', $result->getFoo());
        $this->assertEquals(200, $result->getBar());
    }

    public function testResolvesCorrectlyWithConstructorPromotedProperties(): void
    {
        $authorizationService = new class implements AuthorizationServiceInterface {
            public function isAllowed(string $right, mixed $subject = null): bool
            {
                return $right === 'FOOOOO';
            }
        };
        $input = new InputType(
            TestConstructorPromotedProperties::class,
            'TestConstructorPromotedPropertiesInput',
            null,
            $this->createFactoryContext($this->getTestObjectTypeMapper(), authorizationService: $authorizationService)->fieldsBuilder,
        );
        $input->freeze();
        $fields = $input->getFields();

        $date = new DateTimeImmutable("2022-05-02T04:42:30Z");

        $args = [
            'date' => $date,
            'foo' => 'Foo',
            'bar' => 200,
        ];

        $resolveInfo = $this->createMock(ResolveInfo::class);

        /** @var TestConstructorPromotedProperties $result */
        $result = $input->resolve(null, $args, [], $resolveInfo);

        $this->assertEquals(new DateTime("2022-05-02T04:42:30Z"), $result->getDate());
        $this->assertEquals('Foo', $result->foo);
        $this->assertEquals(200, $result->getBar());
    }

    public function testFailsResolvingFieldWithoutRequiredConstructParam(): void
    {
        $input = new InputType(FooBar::class, 'FooBarInput', null, $this->getFieldsBuilder());
        $input->freeze();
        $fields = $input->getFields();
        $args = ['bar' => 'Bar'];
        $resolveInfo = $this->createMock(ResolveInfo::class);

        $this->expectException(FailedResolvingInputType::class);
        $this->expectExceptionMessage("TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs\FooBar::__construct(): Argument #1 (\$foo) not passed. It should be mapped as required field.");

        $input->resolve(null, $args, [], $resolveInfo);
    }

    public function testSimpleSetterAnnotated(): void
    {
        $input = new InputType(InputWithSetter::class, 'InputWithSetterInput', null, $this->getFieldsBuilder());
        $input->freeze();
        $fields = $input->getFields();
        $args = [
            'foo' => 'Foo',
            'bar' => 200,
        ];

        $resolveInfo = $this->createMock(ResolveInfo::class);
        /** @var TestOnlyConstruct $result */
        $result = $input->resolve(null, $args, [], $resolveInfo);

        $this->assertEquals('Foo', $result->getFoo());
        $this->assertEquals(200, $result->getBar());
    }

    public function testInputTypeIsForcedOnSetter(): void
    {
        $input = new InputType(InputWithSetter::class, 'ForcedTypeInput', null, $this->getFieldsBuilder());
        $input->freeze();

        $fields = $input->getFields();
        $this->assertInstanceOf(NonNull::class, $fields['bar']->getType());
    }

    /**
     * @param class-string $className
     * @param list<string> $fields
     */
    #[TestWith([Employee::class, ['name']])]
    #[TestWith([Harbor::class, ['name']])]
    #[TestWith([Capital::class, ['name']])]
    #[TestWith([Puppy::class, ['weeks', 'name', 'breed', 'legs']])]
    public function testFieldsOfInheritedInputs(string $className, array $fields): void
    {
        $this->assertSame($fields, array_keys($this->mapInheritedInput($className)->getFields()));
    }

    /** @param class-string $className */
    #[TestWith([Employee::class, 'set to Kate'])]
    #[TestWith([Harbor::class, 'constructed with Kate'])]
    // The parent is an input by default, so its field keeps to the property
    #[TestWith([Capital::class, 'Kate'])]
    public function testFieldOfTheParentIsFilledOnce(string $className, string $expected): void
    {
        $input = $this->mapInheritedInput($className);
        $input->getFields();
        $result = $input->resolve(null, ['name' => 'Kate'], [], $this->createStub(ResolveInfo::class));

        $this->assertInstanceOf($className, $result);
        $this->assertSame($expected, $result->name);
    }

    /** @param class-string $className */
    private function mapInheritedInput(string $className): ResolvableMutableInputInterface
    {
        return $this->createFactoryContext(namespaces: ['TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputTypes\Inputs'])
            ->recursiveTypeMapper
            ->mapClassToInputType($className);
    }

    public function testSetterIsCalledOnceAfterAssertValid(): void
    {
        $input = new InputType(InputCountingSetterCalls::class, 'InputCountingSetterCallsInput', null, $this->getFieldsBuilder());
        $input->freeze();
        $input->getFields();
        $input->assertValid();

        $result = $input->resolve(null, ['name' => 'Foo'], [], $this->createMock(ResolveInfo::class));

        $this->assertInstanceOf(InputCountingSetterCalls::class, $result);
        $this->assertSame(1, $result->calls);
    }

    public function testConstructorFieldsAreHydratedBeforeSetters(): void
    {
        $input = new InputType(SetterThatReadsTheConstructor::class, 'SetterInput', null, $this->getFieldsBuilder());
        $input->freeze();
        $input->getFields();

        $result = $input->resolve(null, ['title' => 'Emma', 'author' => 'Austen'], [], $this->createStub(ResolveInfo::class));

        $this->assertInstanceOf(SetterThatReadsTheConstructor::class, $result);
        $this->assertSame('Emma by Austen', $result->label);
    }

    public function testAnOmittedFieldIsSetToUndefined(): void
    {
        $input = new InputType(BookInput::class, 'BookInput', null, $this->getFieldsBuilder());
        $input->freeze();
        $input->getFields();

        $result = $input->resolve(null, ['promoted' => 'a', 'property' => 'b'], [], $this->createStub(ResolveInfo::class));

        $this->assertInstanceOf(BookInput::class, $result);
        $this->assertSame('a', $result->promoted);
        $this->assertSame('b', $result->property);
        $this->assertSame(Undefined::VALUE, $result->omittablePromoted);
        $this->assertSame(Undefined::VALUE, $result->omittableProperty);
    }
}

#[Input]
class SetterThatReadsTheConstructor
{
    public string $label;

    #[Field]
    public function setTitle(string $title): void
    {
        $this->label = $title . ' by ' . $this->author;
    }

    public function __construct(
        #[Field]
        private readonly string $author,
    ) {
    }
}
