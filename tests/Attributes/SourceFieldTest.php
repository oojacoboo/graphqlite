<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Attributes;

use ArgumentCountError;
use Attribute;
use BadMethodCallException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Attributes\Autowire;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\HideParameter;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\MagicField;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Attributes\SourceField;

use function array_filter;

class SourceFieldTest extends TestCase
{
    public function testANameIsRequired(): void
    {
        $this->expectException(ArgumentCountError::class);
        new SourceField();
    }

    public function testTheNameCanBePassedByPosition(): void
    {
        $this->assertSame('price', (new SourceField('price'))->getName());
    }

    public function testTwoTypesAreRefused(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('In a #[SourceField] attribute, you cannot use the outputType and the phpType at the same time. For instance: "#[SourceField(name: \'phone\', outputType: \'String!\')]" or "#[SourceField(name: \'phone\', phpType: \'string\')]"');
        new SourceField(name: 'test', phpType: 'string', outputType: 'String!');
    }

    public function testAttributes(): void
    {
        $logged = new Logged();
        $unmarked = new Field();
        $autowire = new Autowire();
        $sourceField = new SourceField(
            name: 'test',
            attributes: [$logged, $unmarked],
            parameterAttributes: ['foo' => [$autowire, $unmarked]],
        );

        $this->assertSame([$logged], $sourceField->getAttributes()->all(Logged::class));
        $this->assertSame($unmarked, $sourceField->getAttributes()->get(Field::class));
        $this->assertSame(['foo' => [$autowire, $unmarked]], $sourceField->getParameterAttributes());
    }

    /** @param array<object> $attributes */
    #[DataProvider('unorderedAttributesProvider')]
    public function testAnAttributeIsReadUnderAnyKey(array $attributes): void
    {
        foreach ([new SourceField(name: 'test', attributes: $attributes), new MagicField(name: 'test', phpType: 'string', attributes: $attributes)] as $field) {
            $this->assertCount(1, $field->getAttributes()->all(Logged::class));
        }
    }

    /** @return iterable<string, array{array<object>}> */
    public static function unorderedAttributesProvider(): iterable
    {
        yield 'after array_filter()' => [array_filter([null, new Logged()])];
        yield 'string key' => [['access' => new Logged()]];
    }

    /** @param array<mixed> $attributes */
    #[DataProvider('refusedListProvider')]
    public function testAnAttributeListHoldsOnlyAttributesOfTheField(array $attributes, string $message): void
    {
        foreach (
            [
                'SourceField' => static fn () => new SourceField(name: 'test', attributes: $attributes),
                'MagicField' => static fn () => new MagicField(name: 'test', phpType: 'string', attributes: $attributes),
            ] as $attribute => $create
        ) {
            try {
                $create();
                $this->fail('Expected an exception.');
            } catch (BadMethodCallException $exception) {
                $this->assertStringStartsWith('The attributes of #[' . $attribute . '(name: "test")] must be ' . $message, $exception->getMessage());
            }
        }
    }

    /** @return iterable<string, array{array<mixed>, string}> */
    public static function refusedListProvider(): iterable
    {
        yield 'class name' => [[Logged::class], 'objects, such as new Logged(); string given.'];
        yield 'class name after an attribute' => [[new Logged(), Right::class], 'objects, such as new Logged(); string given.'];
        yield 'null first' => [[null, new Logged()], 'objects, such as new Logged(); null given.'];
        yield 'string keys' => [['access' => new Logged(), 'logged' => true], 'objects, such as new Logged(); bool given.'];
        yield 'attribute of a parameter' => [[new Logged(), new HideParameter()], 'attributes of the field, and ' . HideParameter::class . ' is for a parameter.'];
        yield 'attribute of a parameter under a key' => [['x' => new HideParameter()], 'attributes of the field, and ' . HideParameter::class . ' is for a parameter.'];
        yield 'attribute of a property or a parameter' => [
            [
                new #[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
                class {
                },
            ],
            'attributes of the field, and class@anonymous',
        ];

        // It inherits no targets, and "new" does not ask for them
        yield 'subclass of an attribute of a parameter, without targets' => [
            [
                new class extends OnParameter {
                },
            ],
            'attributes of the field, and ' . OnParameter::class . '@anonymous',
        ];
        yield 'attribute that names its parameter' => [[new Logged(), new WithTarget('isbn')], 'attributes of the field, and ' . WithTarget::class . ' is for a parameter.'];
    }

    public function testAParameterAttributeOfTheFieldIsRefused(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('is for a parameter. Pass it as parameterAttributes: ["parameterName" => [...]]. If a field middleware reads it, add Attribute::TARGET_METHOD to its targets instead.');
        new SourceField(name: 'test', attributes: [new HideParameter()]);
    }

    public function testAnAttributeOfTheFieldThatNamesItsParameterIsRefused(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('is for a parameter. Pass it as parameterAttributes: ["parameterName" => [...]]. If a field middleware reads it, rename or remove its getTarget() instead.');
        new SourceField(name: 'test', attributes: [new WithTarget('isbn')]);
    }

    public function testAnAttributeThatNamesItsParameterIsAllowedOnTheParameter(): void
    {
        $attribute = new WithTarget('isbn');

        $this->assertSame(['isbn' => [$attribute]], (new SourceField(name: 'test', parameterAttributes: ['isbn' => [$attribute]]))->getParameterAttributes());
    }

    public function testAParameterAttributeListHoldsObjects(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('The attributes of parameter "foo" in #[SourceField(name: "test")] must be objects, such as new Logged(); string given.');
        new SourceField(name: 'test', parameterAttributes: ['foo' => [HideParameter::class]]);
    }
}

#[Attribute(Attribute::TARGET_PARAMETER)]
class OnParameter
{
}

#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_PARAMETER)]
class WithTarget
{
    public function __construct(private readonly string $for)
    {
    }

    public function getTarget(): string
    {
        return $this->for;
    }
}
