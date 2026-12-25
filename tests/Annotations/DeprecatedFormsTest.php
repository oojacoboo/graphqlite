<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use Attribute;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use stdClass;
use TheCodingMachine\GraphQLite\Annotations\Autowire;
use TheCodingMachine\GraphQLite\Annotations\Decorate;
use TheCodingMachine\GraphQLite\Annotations\Exceptions\InvalidParameterException;
use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Factory;
use TheCodingMachine\GraphQLite\Annotations\FailWith;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\HideParameter;
use TheCodingMachine\GraphQLite\Annotations\InjectUser;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\MagicField;
use TheCodingMachine\GraphQLite\Annotations\Mutation;
use TheCodingMachine\GraphQLite\Annotations\ParameterAnnotationInterface;
use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\Annotations\Security;
use TheCodingMachine\GraphQLite\Annotations\SourceField;
use TheCodingMachine\GraphQLite\Annotations\Subscription;
use TheCodingMachine\GraphQLite\Annotations\Type;
use TheCodingMachine\GraphQLite\Annotations\UseInputType;
use TheCodingMachine\GraphQLite\Parameters\DefaultValueParameter;
use TheCodingMachine\GraphQLite\Tests\AbstractQueryProvider;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;

/** The forms of the attributes that GraphQLite 9 refuses raise a notice; what the notice recommends raises none. */
final class DeprecatedFormsTest extends AbstractQueryProvider
{
    use CollectsDeprecations;

    /**
     * @param Closure(): object $deprecated
     * @param Closure(): object $recommended
     */
    #[DataProvider('provideArrays')]
    public function testArrayArgument(Closure $deprecated, string $notice, Closure $recommended): void
    {
        $this->assertSame([$notice], $this->collectDeprecations($deprecated));
        $this->assertSame([], $this->collectDeprecations($recommended));

        $this->collectDeprecations(function () use ($deprecated, $recommended): void {
            $this->assertEquals($recommended(), $deprecated());
        });
    }

    /** @return iterable<string, array{Closure(): object, string, Closure(): object}> */
    public static function provideArrays(): iterable
    {
        yield 'Query' => [
            static fn () => new Query(['name' => 'products', 'outputType' => 'String', 'description' => 'All']),
            self::arrayNotice('Query', 'name: ..., outputType: ..., description: ...'),
            static fn () => new Query(name: 'products', outputType: 'String', description: 'All'),
        ];
        yield 'Mutation' => [
            static fn () => new Mutation(['name' => 'save']),
            self::arrayNotice('Mutation', 'name: ...'),
            static fn () => new Mutation(name: 'save'),
        ];
        yield 'Subscription' => [
            static fn () => new Subscription(['outputType' => 'String']),
            self::arrayNotice('Subscription', 'outputType: ...'),
            static fn () => new Subscription(outputType: 'String'),
        ];
        yield 'Field' => [
            static fn () => new Field(['inputType' => 'ID', 'for' => 'PostInput', 'name' => 'title']),
            self::arrayNotice('Field', 'name: ..., for: ..., inputType: ...'),
            static fn () => new Field(name: 'title', for: 'PostInput', inputType: 'ID'),
        ];
        yield 'A subclass' => [
            static fn () => new PublicQuery(['name' => 'products']),
            self::arrayNotice('PublicQuery', 'name: ...'),
            static fn () => new PublicQuery(name: 'products'),
        ];
        yield 'Type' => [
            static fn () => new Type(['class' => stdClass::class, 'default' => false, 'useEnumValues' => true]),
            self::arrayNotice('Type', 'class: ..., default: ..., useEnumValues: ...'),
            static fn () => new Type(class: stdClass::class, default: false, useEnumValues: true),
        ];
        yield 'ExtendType' => [
            static fn () => new ExtendType(['class' => stdClass::class, 'description' => 'More']),
            self::arrayNotice('ExtendType', 'class: ..., description: ...'),
            static fn () => new ExtendType(class: stdClass::class, description: 'More'),
        ];
        yield 'ExtendType, class with a leading backslash' => [
            static fn () => new ExtendType(['class' => '\\stdClass']),
            self::arrayNotice('ExtendType', 'class: ...'),
            static fn () => new ExtendType(class: '\\stdClass'),
        ];
        yield 'Input' => [
            static fn () => new Input(['name' => 'PostInput']),
            self::arrayNotice('Input', 'name: ...'),
            static fn () => new Input(name: 'PostInput'),
        ];
        yield 'Factory with a name only' => [
            static fn () => new Factory(['name' => 'X']),
            'Passing an array to #[Factory] is deprecated and refused in GraphQLite 9. Write #[Factory(name: "X", default: false)]; without default: false it becomes the default factory of its class.',
            static fn () => new Factory(name: 'X', default: false),
        ];
        yield 'Factory with a name and a description' => [
            static fn () => new Factory(['name' => 'X', 'description' => 'By id']),
            'Passing an array to #[Factory] is deprecated and refused in GraphQLite 9. Write #[Factory(name: "X", default: false, description: ...)]; without default: false it becomes the default factory of its class.',
            static fn () => new Factory(name: 'X', default: false, description: 'By id'),
        ];
        yield 'Factory with a default in the array' => [
            static fn () => new Factory(['name' => 'X', 'default' => true]),
            self::arrayNotice('Factory', 'name: ..., default: ...'),
            static fn () => new Factory(name: 'X', default: true),
        ];
        yield 'Factory with a default next to the array' => [
            static fn () => new Factory(['name' => 'X'], default: true),
            self::arrayNotice('Factory', 'name: ...'),
            static fn () => new Factory(name: 'X', default: true),
        ];
        yield 'Factory without a name' => [
            static fn () => new Factory(['description' => 'By id']),
            self::arrayNotice('Factory', 'description: ...'),
            static fn () => new Factory(description: 'By id'),
        ];
        yield 'Decorate' => [
            static fn () => new Decorate(['inputTypeName' => 'X']),
            self::arrayNotice('Decorate', 'inputTypeName: ...'),
            static fn () => new Decorate(inputTypeName: 'X'),
        ];
        yield 'Decorate, value' => [
            static fn () => new Decorate(['value' => 'X']),
            self::arrayNotice('Decorate', 'inputTypeName: ...'),
            static fn () => new Decorate('X'),
        ];
        yield 'Right' => [
            static fn () => new Right(['name' => 'EDIT']),
            self::arrayNotice('Right', 'name: ...'),
            static fn () => new Right(name: 'EDIT'),
        ];
        yield 'Right, value' => [
            static fn () => new Right(['value' => 'EDIT']),
            self::arrayNotice('Right', 'name: ...'),
            static fn () => new Right('EDIT'),
        ];
        yield 'Security' => [
            static fn () => new Security(['expression' => 'foo', 'message' => 'No', 'statusCode' => 404]),
            self::arrayNotice('Security', 'expression: ..., message: ..., statusCode: ...'),
            static fn () => new Security(expression: 'foo', message: 'No', statusCode: 404),
        ];
        yield 'Security, value' => [
            static fn () => new Security(['value' => 'foo', 'failWith' => null]),
            self::arrayNotice('Security', 'expression: ..., failWith: ...'),
            static fn () => new Security('foo', failWith: null),
        ];
        yield 'Security, rule' => [
            static fn () => new Security(['rule' => ['Rules', 'edit']]),
            self::arrayNotice('Security', 'rule: ...'),
            static fn () => new Security(rule: ['Rules', 'edit']),
        ];
        yield 'FailWith' => [
            static fn () => new FailWith(['value' => null]),
            '#[FailWith([\'value\' => ...])] is deprecated and refused in GraphQLite 9. Pass the value itself: #[FailWith(value: ...)].',
            static fn () => new FailWith(value: null),
        ];
        yield 'Autowire' => [
            static fn () => new Autowire(['identifier' => 'mailer']),
            self::arrayNotice('Autowire', 'identifier: ...'),
            static fn () => new Autowire(identifier: 'mailer'),
        ];
        yield 'Autowire, value' => [
            static fn () => new Autowire(['value' => 'mailer']),
            self::arrayNotice('Autowire', 'identifier: ...'),
            static fn () => new Autowire('mailer'),
        ];
        yield 'UseInputType' => [
            static fn () => new UseInputType(['inputType' => 'ID']),
            self::arrayNotice('UseInputType', 'inputType: ...'),
            static fn () => new UseInputType(inputType: 'ID'),
        ];
        yield 'SourceField' => [
            static fn () => new SourceField(['name' => 'price', 'phpType' => 'int', 'sourceName' => 'cost']),
            self::arrayNotice('SourceField', 'name: ..., phpType: ..., sourceName: ...'),
            static fn () => new SourceField(name: 'price', phpType: 'int', sourceName: 'cost'),
        ];
        yield 'MagicField' => [
            static fn () => new MagicField(['name' => 'price', 'outputType' => 'Int', 'description' => 'Net']),
            self::arrayNotice('MagicField', 'name: ..., outputType: ..., description: ...'),
            static fn () => new MagicField(name: 'price', outputType: 'Int', description: 'Net'),
        ];
        yield 'SourceField, an empty list of annotations' => [
            static fn () => new SourceField(['annotations' => []], name: 'price'),
            self::arrayNotice('SourceField', 'name: ..., outputType: ..., phpType: ..., description: ..., sourceName: ...'),
            static fn () => new SourceField(name: 'price'),
        ];
        yield 'MagicField, an empty list of annotations' => [
            static fn () => new MagicField(['annotations' => []], name: 'price', phpType: 'int'),
            self::arrayNotice('MagicField', 'name: ..., outputType: ..., phpType: ..., description: ..., sourceName: ...'),
            static fn () => new MagicField(name: 'price', phpType: 'int'),
        ];
        yield 'Nothing the attribute reads' => [
            static fn () => new Query(['products']),
            self::arrayNotice('Query', 'name: ..., outputType: ..., description: ...'),
            static fn () => new Query(),
        ];
    }

    /**
     * @param Closure(): object $deprecated
     * @param list<string> $notices
     */
    #[DataProvider('provideRefusedArguments')]
    public function testRefusedArgument(Closure $deprecated, array $notices): void
    {
        $this->assertSame($notices, $this->collectDeprecations($deprecated));
    }

    /** @return iterable<string, array{Closure(): object, list<string>}> */
    public static function provideRefusedArguments(): iterable
    {
        yield 'for on Autowire' => [static fn () => new Autowire(for: '$mailer'), [self::forNotice('Autowire', 'mailer')]];
        yield 'for on Autowire with an identifier' => [
            static fn () => new Autowire('app.mailer', for: '$mailer'),
            [self::forNotice('Autowire', 'mailer')],
        ];
        yield 'for on Autowire in the array' => [
            static fn () => new Autowire(['for' => 'mailer']),
            [self::forNotice('Autowire', 'mailer')],
        ];
        yield 'for on Autowire in the array with an identifier' => [
            static fn () => new Autowire(['for' => 'mailer', 'identifier' => 'app.mailer']),
            [self::arrayNotice('Autowire', 'identifier: ...'), self::forNotice('Autowire', 'mailer')],
        ];
        yield 'for on HideParameter' => [
            static fn () => new HideParameter(for: '$id'),
            [self::forNotice('HideParameter', 'id')],
        ];
        yield 'for on HideParameter in the array' => [
            static fn () => new HideParameter(['for' => 'id']),
            [self::forNotice('HideParameter', 'id')],
        ];
        yield 'for on InjectUser in the array' => [
            static fn () => new InjectUser(['for' => '$user']),
            [self::forNotice('InjectUser', 'user')],
        ];
        yield 'for on UseInputType' => [
            static fn () => new UseInputType(for: '$id', inputType: 'ID'),
            [self::forNotice('UseInputType', 'id')],
        ];
        yield 'for on UseInputType in the array' => [
            static fn () => new UseInputType(['for' => 'id', 'inputType' => 'ID']),
            [self::arrayNotice('UseInputType', 'inputType: ...'), self::forNotice('UseInputType', 'id')],
        ];
        yield 'annotations in the array' => [
            static fn () => new SourceField(['annotations' => [new Logged()]], name: 'price'),
            ['#[SourceField(name: "price", annotations: [...])] is deprecated and refused in GraphQLite 9. Pass field attributes as attributes: [...].'],
        ];
        yield 'A list without objects on SourceField' => [
            static fn () => new SourceField([Logged::class], name: 'price'),
            ['#[SourceField(name: "price")] ignores the items in its list that are not attributes of a field; GraphQLite 9 refuses them. List the attributes as objects, such as new Logged(), and remove the rest.'],
        ];
        yield 'A list without objects on MagicField' => [
            static fn () => new MagicField([Logged::class], name: 'price', phpType: 'int'),
            ['#[MagicField(name: "price")] ignores the items in its list that are not attributes of a field; GraphQLite 9 refuses them. List the attributes as objects, such as new Logged(), and remove the rest.'],
        ];
    }

    public function testCurrentFormsRaiseNothing(): void
    {
        $this->assertSame([], $this->collectDeprecations(static function (): void {
            new Query();
            new Query([], name: 'products');
            new Field();
            new Field(for: ['Post', 'PostInput']);
            new Type();
            new Type([], class: stdClass::class);
            new Input(default: true);
            new Factory();
            new Factory(name: 'X');
            new FailWith(null);
            new Autowire();
            new HideParameter();
            new InjectUser();
            new UseInputType('ID');
            new SourceField(name: 'price', attributes: [new Logged()]);
            new MagicField(name: 'price', phpType: 'int', attributes: [new Logged()]);
        }));
    }

    /** GraphQLite 9 refuses this fallback in every form, so there is no form to recommend */
    public function testFallbackWithOnlyAValueKeyRaisesNothing(): void
    {
        $this->assertSame([], $this->collectDeprecations(function (): void {
            $this->assertSame(['value' => 1], (new FailWith(['value' => ['value' => 1]]))->getValue());
            $this->assertSame(['value' => 1], (new FailWith(value: ['value' => 1]))->getValue());
        }));
    }

    public function testParameterAttributeOnAMethod(): void
    {
        $fieldsBuilder = $this->getFieldsBuilder();
        $read = static fn (object|string $controller, string $method): array => $fieldsBuilder->getParameters(new ReflectionMethod($controller, $method));

        $parameters = [];
        $this->assertSame(
            [
                "Using '" . ParameterAnnotationInterface::class . "' over methods is deprecated. Found attribute '" . Hidden::class
                . "' over '" . HidingController::class . ":onMethod'. Please target annotation to the parameter '\$email' instead. "
                . 'GraphQLite 9 no longer reads it there, so a validation or default it adds would stop working.',
            ],
            $this->collectDeprecations(static function () use ($read, &$parameters): void {
                $parameters = $read(HidingController::class, 'onMethod');
            }),
        );
        $this->assertInstanceOf(DefaultValueParameter::class, $parameters['email']);

        $anonymous = new class {
            #[Hidden]
            public function onMethod(string $email = ''): void
            {
            }
        };
        $this->assertStringContainsString(
            "over 'class@anonymous:onMethod'. Please",
            $this->collectDeprecations(static fn () => $read($anonymous, 'onMethod'))[0],
        );

        $this->assertSame([], $this->collectDeprecations(static function () use ($read, &$parameters): void {
            $parameters = $read(HidingController::class, 'onParameter');
        }));
        $this->assertInstanceOf(DefaultValueParameter::class, $parameters['email']);
    }

    public function testParameterAttributeOnAMethodHasToNameAParameter(): void
    {
        $method = new ReflectionMethod(HidingController::class, 'withoutTheParameter');

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('Parameter "email" declared in annotation "' . Hidden::class . '" of method "' . HidingController::class . '::withoutTheParameter()" does not exist.');
        $this->getFieldsBuilder()->getParameters($method);
    }

    private static function arrayNotice(string $attribute, string $arguments): string
    {
        return 'Passing an array to #[' . $attribute . '] is deprecated and refused in GraphQLite 9. Use named arguments: ' . $arguments . '.';
    }

    private static function forNotice(string $attribute, string $for): string
    {
        return '#[' . $attribute . '(for: "' . $for . '")] is deprecated and refused in GraphQLite 9. Remove "for": on a parameter the attribute applies to that parameter, and for a #[SourceField] it is listed under the parameter name in parameterAttributes.';
    }
}

#[Attribute(Attribute::TARGET_METHOD)]
class PublicQuery extends Query
{
}

#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_PARAMETER)]
class Hidden extends HideParameter
{
    public function getTarget(): string
    {
        return 'email';
    }
}

class HidingController
{
    #[Hidden]
    public function onMethod(string $email = ''): void
    {
    }

    public function onParameter(#[Hidden] string $email = ''): void
    {
    }

    #[Hidden]
    public function withoutTheParameter(string $name = ''): void
    {
    }
}
