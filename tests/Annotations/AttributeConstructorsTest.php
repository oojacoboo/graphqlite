<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use stdClass;
use TheCodingMachine\GraphQLite\Annotations\Autowire;
use TheCodingMachine\GraphQLite\Annotations\Decorate;
use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Factory;
use TheCodingMachine\GraphQLite\Annotations\FailWith;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\HideParameter;
use TheCodingMachine\GraphQLite\Annotations\InjectUser;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\MagicField;
use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\Annotations\Security;
use TheCodingMachine\GraphQLite\Annotations\SourceField;
use TheCodingMachine\GraphQLite\Annotations\Type;
use TheCodingMachine\GraphQLite\Annotations\UseInputType;
use TheCodingMachine\GraphQLite\Attributes\AttributeBag;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;
use TypeError;

/** What each attribute answers for its named arguments, its positional form and its defaults */
final class AttributeConstructorsTest extends TestCase
{
    use CollectsDeprecations;

    /**
     * @param Closure(): object $create
     * @param array<string, mixed> $expected By getter
     */
    #[DataProvider('provideAttributes')]
    public function testGetters(Closure $create, array $expected): void
    {
        $this->assertSame([], $this->collectDeprecations(function () use ($create, $expected): void {
            $attribute = $create();
            $answers = [];
            foreach ($expected as $getter => $value) {
                $answers[$getter] = $attribute->{$getter}();
            }

            $this->assertEquals($expected, $answers);
            foreach ($expected as $getter => $value) {
                if ($value instanceof AttributeBag) {
                    continue;
                }

                $this->assertSame($value, $answers[$getter], $getter);
            }
        }));
    }

    /** @param class-string $attributeClass */
    #[TestWith([Query::class])]
    #[TestWith([Field::class])]
    #[TestWith([Type::class])]
    #[TestWith([ExtendType::class])]
    #[TestWith([Input::class])]
    #[TestWith([Factory::class])]
    #[TestWith([Decorate::class])]
    #[TestWith([Right::class])]
    #[TestWith([UseInputType::class])]
    #[TestWith([Autowire::class])]
    #[TestWith([Security::class])]
    #[TestWith([SourceField::class])]
    #[TestWith([MagicField::class])]
    public function testNoArrayOfArguments(string $attributeClass): void
    {
        foreach ([[], ['name' => 'x']] as $arguments) {
            try {
                new $attributeClass($arguments);
                $this->fail('Expected an error.');
            } catch (TypeError $error) {
                $this->assertStringContainsString('Argument #1', $error->getMessage());
            }
        }
    }

    /** @return iterable<string, array{Closure(): object, array<string, mixed>}> */
    public static function provideAttributes(): iterable
    {
        yield 'Query' => [
            static fn () => new Query(name: 'products', outputType: '[Product!]!', description: 'All'),
            ['getName' => 'products', 'getOutputType' => '[Product!]!', 'getDescription' => 'All'],
        ];

        yield 'Query, defaults' => [
            static fn () => new Query(),
            ['getName' => null, 'getOutputType' => null, 'getDescription' => null],
        ];

        yield 'Field' => [
            static fn () => new Field(name: 'title', outputType: 'ID', for: ['Post', 'PostInput'], description: 'Its title', inputType: 'ID!'),
            ['getName' => 'title', 'getOutputType' => 'ID', 'getFor' => ['Post', 'PostInput'], 'getDescription' => 'Its title', 'getInputType' => 'ID!'],
        ];

        yield 'Field for one type' => [static fn () => new Field(for: 'Post'), ['getFor' => ['Post']]];
        yield 'Field for no type' => [static fn () => new Field(for: []), ['getFor' => null]];
        yield 'Field, defaults' => [
            static fn () => new Field(),
            ['getName' => null, 'getOutputType' => null, 'getFor' => null, 'getDescription' => null, 'getInputType' => null],
        ];

        yield 'Type' => [
            static fn () => new Type(class: '\\stdClass', name: 'Thing', default: false, useEnumValues: true, description: 'A thing'),
            ['getClass' => stdClass::class, 'isSelfType' => false, 'getName' => 'Thing', 'isDefault' => false, 'useEnumValues' => true, 'getDescription' => 'A thing'],
        ];

        yield 'Type, defaults' => [
            static fn () => new Type(),
            ['getClass' => null, 'isSelfType' => true, 'getName' => null, 'isDefault' => true, 'useEnumValues' => false, 'getDescription' => null],
        ];

        yield 'ExtendType of a class' => [
            static fn () => new ExtendType(class: '\\stdClass', description: 'More'),
            ['getClass' => stdClass::class, 'getName' => null, 'getDescription' => 'More'],
        ];

        yield 'ExtendType of a name' => [
            static fn () => new ExtendType(name: 'Thing'),
            ['getClass' => null, 'getName' => 'Thing', 'getDescription' => null],
        ];

        yield 'Input' => [
            static fn () => new Input(name: 'PostInput', default: true, description: 'A post'),
            ['getName' => 'PostInput', 'isDefault' => true, 'getDescription' => 'A post'],
        ];

        yield 'Input, defaults' => [static fn () => new Input(), ['getName' => null, 'isDefault' => true, 'getDescription' => null]];
        yield 'A named Input is not the default' => [static fn () => new Input(name: 'X'), ['getName' => 'X', 'isDefault' => false]];
        yield 'Input that is not the default' => [static fn () => new Input(default: false), ['getName' => null, 'isDefault' => false]];

        yield 'Factory' => [
            static fn () => new Factory(name: 'X', default: false, description: 'By id'),
            ['getName' => 'X', 'isDefault' => false, 'getDescription' => 'By id'],
        ];

        yield 'Factory, defaults' => [static fn () => new Factory(), ['getName' => null, 'isDefault' => true, 'getDescription' => null]];
        yield 'A named Factory is the default' => [static fn () => new Factory(name: 'X'), ['getName' => 'X', 'isDefault' => true]];

        yield 'Decorate' => [static fn () => new Decorate(inputTypeName: 'X'), ['getInputTypeName' => 'X']];
        yield 'Decorate, by position' => [static fn () => new Decorate('X'), ['getInputTypeName' => 'X']];

        yield 'Right' => [static fn () => new Right(name: 'EDIT'), ['getName' => 'EDIT']];
        yield 'Right, by position' => [static fn () => new Right('EDIT'), ['getName' => 'EDIT']];

        yield 'UseInputType' => [static fn () => new UseInputType(inputType: 'ID'), ['getInputType' => 'ID']];
        yield 'UseInputType, by position' => [static fn () => new UseInputType('ID'), ['getInputType' => 'ID']];

        yield 'Autowire' => [static fn () => new Autowire(identifier: 'mailer'), ['getIdentifier' => 'mailer']];
        yield 'Autowire, by position' => [static fn () => new Autowire('mailer'), ['getIdentifier' => 'mailer']];
        yield 'Autowire, defaults' => [static fn () => new Autowire(), ['getIdentifier' => null]];

        yield 'HideParameter' => [static fn () => new HideParameter(), []];
        yield 'InjectUser' => [static fn () => new InjectUser(), []];

        yield 'Security with an expression' => [
            static fn () => new Security(expression: 'is_logged()', message: 'No', statusCode: 404),
            ['hasExpression' => true, 'getExpression' => 'is_logged()', 'getRule' => null, 'isFailWithSet' => false, 'hasMessage' => true, 'getMessage' => 'No', 'getStatusCode' => 404],
        ];

        yield 'Security with a rule' => [
            static fn () => new Security(rule: ['Rules', 'edit'], failWith: 0),
            ['hasExpression' => false, 'getRule' => ['Rules', 'edit'], 'isFailWithSet' => true, 'getFailWith' => 0],
        ];

        yield 'Security with an empty expression and a rule' => [
            static fn () => new Security('', rule: ['Rules', 'edit']),
            ['hasExpression' => false, 'getRule' => ['Rules', 'edit']],
        ];

        yield 'Security that fails with null' => [
            static fn () => new Security('is_logged()', failWith: null),
            ['getExpression' => 'is_logged()', 'isFailWithSet' => true, 'getFailWith' => null],
        ];

        yield 'Security, by position and defaults' => [
            static fn () => new Security('is_logged()'),
            ['hasExpression' => true, 'getExpression' => 'is_logged()', 'getRule' => null, 'isFailWithSet' => false, 'hasMessage' => false, 'getMessage' => 'Access denied.', 'getStatusCode' => 403],
        ];

        yield 'FailWith' => [static fn () => new FailWith(value: 'none'), ['getValue' => 'none']];
        yield 'FailWith, by position' => [static fn () => new FailWith('none'), ['getValue' => 'none']];
        yield 'FailWith null, by position' => [static fn () => new FailWith(null), ['getValue' => null]];
        yield 'FailWith an empty list' => [static fn () => new FailWith(value: []), ['getValue' => []]];
        yield 'FailWith an array with more keys than value' => [
            static fn () => new FailWith(value: ['value' => 1, 'unit' => 'EUR']),
            ['getValue' => ['value' => 1, 'unit' => 'EUR']],
        ];

        $logged = new Logged();
        $hidden = new HideParameter();
        yield 'SourceField' => [
            static fn () => new SourceField(name: 'price', outputType: 'Int', description: 'Net', sourceName: 'cost', attributes: [$logged], parameterAttributes: ['currency' => [$hidden]]),
            ['getName' => 'price', 'getOutputType' => 'Int', 'getPhpType' => null, 'getDescription' => 'Net', 'getSourceName' => 'cost', 'getAttributes' => new AttributeBag([$logged]), 'getParameterAttributes' => ['currency' => [$hidden]], 'shouldFetchFromMagicProperty' => false],
        ];

        yield 'SourceField with a PHP type' => [static fn () => new SourceField(name: 'price', phpType: 'int'), ['getOutputType' => null, 'getPhpType' => 'int']];
        yield 'SourceField, defaults' => [
            static fn () => new SourceField(name: 'price'),
            ['getName' => 'price', 'getOutputType' => null, 'getPhpType' => null, 'getDescription' => null, 'getSourceName' => null, 'getAttributes' => new AttributeBag(), 'getParameterAttributes' => [], 'shouldFetchFromMagicProperty' => false],
        ];

        yield 'MagicField' => [
            static fn () => new MagicField(name: 'price', phpType: 'int', description: 'Net', sourceName: 'cost', attributes: [$logged]),
            ['getName' => 'price', 'getOutputType' => null, 'getPhpType' => 'int', 'getDescription' => 'Net', 'getSourceName' => 'cost', 'getAttributes' => new AttributeBag([$logged]), 'getParameterAttributes' => [], 'shouldFetchFromMagicProperty' => true],
        ];

        yield 'MagicField, defaults' => [
            static fn () => new MagicField(name: 'price', outputType: 'Int'),
            ['getName' => 'price', 'getOutputType' => 'Int', 'getPhpType' => null, 'getDescription' => null, 'getSourceName' => null, 'getAttributes' => new AttributeBag(), 'getParameterAttributes' => [], 'shouldFetchFromMagicProperty' => true],
        ];
    }
}
