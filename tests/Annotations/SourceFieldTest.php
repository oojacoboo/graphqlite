<?php

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use BadMethodCallException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use stdClass;
use TheCodingMachine\GraphQLite\Annotations\Autowire;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\HideParameter;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\MagicField;
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\Annotations\SourceField;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;

use function array_filter;
use function sprintf;

class SourceFieldTest extends TestCase
{
    use CollectsDeprecations;

    public function testExceptionInConstruct(): void
    {
        $this->expectException(BadMethodCallException::class);
        new SourceField([]);
    }

    public function testExceptionInConstruct2(): void
    {
        $this->expectException(BadMethodCallException::class);
        new SourceField(['name'=>'test', 'annotations'=>new Field()]);
    }

    public function testExceptionInConstruct3(): void
    {
        $this->expectException(BadMethodCallException::class);
        new SourceField(['name'=>'test', 'phpType'=>'string', 'outputType'=>'String!']);
    }

    public function testAttributes(): void
    {
        $this->assertSame([], $this->collectDeprecations(function (): void {
            $logged = new Logged();
            $unmarked = new Field();
            $autowire = new Autowire();
            $sourceField = new SourceField(
                [$logged, $unmarked],
                name: 'test',
                parameterAttributes: ['foo' => [$autowire, $unmarked]],
            );

            $this->assertSame([$logged], $sourceField->getAttributes()->all(Logged::class));
            $this->assertSame($unmarked, $sourceField->getAttributes()->get(Field::class));
            $this->assertSame(['foo' => [$autowire, $unmarked]], $sourceField->getParameterAttributes());
        }));
    }

    /** @param array<mixed> $attributes */
    #[DataProvider('unorderedAttributesProvider')]
    public function testAnAttributeIsReadUnderAnyKey(array $attributes): void
    {
        $this->assertSame([], $this->collectDeprecations(function () use ($attributes): void {
            foreach ([new SourceField($attributes, name: 'test'), new MagicField($attributes, name: 'test', phpType: 'string')] as $field) {
                $this->assertCount(1, $field->getAttributes()->all(Logged::class));
            }
        }));
    }

    /** @return iterable<string, array{array<mixed>}> */
    public static function unorderedAttributesProvider(): iterable
    {
        yield 'after array_filter()' => [array_filter([null, new Logged()])];
        yield 'string key' => [['access' => new Logged()]];
    }

    /** @param array<mixed> $attributes */
    #[DataProvider('oldArrayProvider')]
    public function testTheOldArrayIgnoresItsOtherEntries(array $attributes, string $ignored): void
    {
        $this->assertSame(
            [
                'Passing an array to #[SourceField(name: "test")] is deprecated and refused in GraphQLite 9. Use named arguments: name: .... It ignores the other keys of the array: ' . $ignored . '.',
                'Passing an array to #[MagicField(name: "test")] is deprecated and refused in GraphQLite 9. Use named arguments: name: .... It ignores the other keys of the array: ' . $ignored . '.',
            ],
            $this->collectDeprecations(function () use ($attributes): void {
                foreach ([new SourceField($attributes), new MagicField($attributes, phpType: 'string')] as $field) {
                    $this->assertSame('test', $field->getName());
                    $this->assertSame([], $field->getAttributes()->all(stdClass::class));
                    foreach ([Right::class, Logged::class, HideParameter::class] as $attribute) {
                        $this->assertSame([], $field->getAttributes()->all($attribute));
                    }
                    $this->assertSame([], $field->getParameterAttributes());
                }
            }),
        );
    }

    public function testIgnoredKeysAreReportedForEveryField(): void
    {
        $raise = static function (string $name): void {
            new SourceField(['name' => $name, 'right' => new Right('A')]);
            new MagicField(['name' => $name, 'phpType' => 'string', 'right' => new Right('A')]);
        };

        $this->assertCount(4, $this->collectDeprecations(static function () use ($raise): void {
            $raise('first');
            $raise('second');
            $raise('second');
        }));
        // Nothing is lost here, so one notice for the attribute is enough
        $this->assertSame(
            ['Passing an array to #[SourceField] is deprecated and refused in GraphQLite 9. Use named arguments: name: ....'],
            $this->collectDeprecations(static function (): void {
                new SourceField(['name' => 'first']);
                new SourceField(['name' => 'second']);
            }),
        );
    }

    /** @return iterable<string, array{array<mixed>, string}> */
    public static function oldArrayProvider(): iterable
    {
        yield 'attribute and a value' => [['name' => 'test', 'right' => new Right('A'), 'logged' => true], 'right, logged'];
        yield 'attribute and null' => [['name' => 'test', 'right' => new Right('A'), 'failWith' => null], 'right, failWith'];
        yield 'attribute of a parameter' => [['name' => 'test', 'x' => new HideParameter()], 'x'];
        yield 'attribute without a key' => [['name' => 'test', new Logged()], '0'];
        yield 'class name' => [['name' => 'test', Logged::class], '0'];
    }

    /**
     * @param array<mixed> $attributes
     * @param int $logged How many of the attributes are read
     */
    #[DataProvider('mixedListProvider')]
    public function testAListIgnoresWhatIsNoAttributeOfTheField(array $attributes, int $logged): void
    {
        $notice = '#[%s(name: "test")] ignores the items in its list that are not attributes of a field; GraphQLite 9 refuses them. '
            . 'List the attributes as objects, such as new Logged(), and remove the rest.';

        $this->assertSame(
            [sprintf($notice, 'SourceField'), sprintf($notice, 'MagicField')],
            $this->collectDeprecations(function () use ($attributes, $logged): void {
                foreach ([new SourceField($attributes, name: 'test'), new MagicField($attributes, name: 'test', phpType: 'string')] as $field) {
                    $this->assertCount($logged, $field->getAttributes()->all(Logged::class));
                    $this->assertSame([], $field->getAttributes()->all(HideParameter::class));
                }
            }),
        );
    }

    /** @return iterable<string, array{array<mixed>, int}> */
    public static function mixedListProvider(): iterable
    {
        yield 'string keys' => [['access' => new Logged(), 'logged' => true], 1];
        yield 'null first' => [[null, new Logged()], 1];
        yield 'class name' => [[Logged::class], 0];
        yield 'attribute of a parameter under a key' => [['x' => new HideParameter()], 0];
    }

    /** What it held may be a guard, so it is not ignored */
    #[TestWith([['name' => 'test', 'annotations' => [new Logged()]]])]
    #[TestWith([['annotations' => new Logged()]])]
    public function testAnnotationsInTheOldArrayAreRefused(array $attributes): void
    {
        foreach ([static fn () => new SourceField($attributes, name: 'test'), static fn () => new MagicField($attributes, name: 'test', phpType: 'string')] as $create) {
            try {
                $create();
                $this->fail('Expected an exception.');
            } catch (BadMethodCallException $exception) {
                $this->assertStringStartsWith('"annotations" was removed from #[SourceField] and #[MagicField] in GraphQLite 9.', $exception->getMessage());
            }
        }
    }

    /** It inherits no targets, and "new" does not ask for them */
    public function testASubclassOfAParameterAttributeIsRefused(): void
    {
        $hidden = new class extends HideParameter {
        };

        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('is for a parameter.');
        new SourceField([$hidden], name: 'test');
    }

    public function testAParameterAttributeOfTheFieldIsRefused(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('The attributes of #[SourceField(name: "test")] must be attributes of the field, and TheCodingMachine\GraphQLite\Annotations\HideParameter is for a parameter. Pass it as parameterAttributes: ["parameterName" => [...]].');
        new SourceField([new Logged(), new HideParameter()], name: 'test');
    }

    public function testAnAttributeListHoldsObjects(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('The attributes of #[SourceField(name: "test")] must be objects, such as new Logged(); string given.');
        new SourceField([new Logged(), Right::class], name: 'test');
    }

    public function testAParameterAttributeListHoldsObjects(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('The attributes of parameter "foo" in #[SourceField(name: "test")] must be objects, such as new Logged(); string given.');
        new SourceField(name: 'test', parameterAttributes: ['foo' => [HideParameter::class]]);
    }
}
