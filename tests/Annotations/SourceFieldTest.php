<?php

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use BadMethodCallException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Annotations\Autowire;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\HideParameter;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\MagicField;
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\Annotations\SourceField;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;

use function array_filter;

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

	public function testAnnotations(): void
	{
		$magicField = new SourceField(['name'=>'test', 'outputType'=>'String!', 'annotations'=>[new Logged(), new Autowire(['for'=>'foo'])]]);

		$this->assertNotEmpty($magicField->getMiddlewareAnnotations()->getAnnotationsByType(Logged::class));
		$this->assertNotEmpty($magicField->getParameterAnnotations()['foo']->getAnnotationsByType(Autowire::class));
	}

	public function testAnnotationsFromParameter(): void
	{
		$magicField = new SourceField(name: 'test', outputType: 'String!', annotations: [new Logged(), new Autowire(['for'=>'foo'])]);

		$this->assertNotEmpty($magicField->getMiddlewareAnnotations()->getAnnotationsByType(Logged::class));
		$this->assertNotEmpty($magicField->getParameterAnnotations()['foo']->getAnnotationsByType(Autowire::class));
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
            $this->assertSame([$logged], $sourceField->getMiddlewareAnnotations()->getAnnotationsByType(Logged::class));
            $this->assertSame(['foo' => [$autowire, $unmarked]], $sourceField->getParameterAttributes());
            $this->assertSame($autowire, $sourceField->getParameterAnnotations()['foo']->getAnnotationByType(Autowire::class));
            $this->assertSame($unmarked, $sourceField->getParameterAnnotations()['foo']->get(Field::class));
        }));
    }

    public function testAttributesNextToAnnotations(): void
    {
        $hideFoo = new HideParameter(for: 'foo');
        $autowire = new Autowire();
        $hideBar = new HideParameter();
        $sourceField = new SourceField(
            [new Logged()],
            name: 'test',
            annotations: [new Right('EDIT'), $hideFoo],
            parameterAttributes: ['foo' => [$autowire], 'bar' => [$hideBar]],
        );

        $this->assertCount(1, $sourceField->getAttributes()->all(Logged::class));
        $this->assertCount(1, $sourceField->getAttributes()->all(Right::class));
        $this->assertSame(['foo' => [$hideFoo, $autowire], 'bar' => [$hideBar]], $sourceField->getParameterAttributes());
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

    public function testAnAttributeNextToTheOldArgumentsIsRead(): void
    {
        $this->assertSame(
            ['Passing an array to #[SourceField] is deprecated and refused in GraphQLite 9. Use named arguments: name: ....'],
            $this->collectDeprecations(function (): void {
                $sourceField = new SourceField(['name' => 'test', new Logged()]);

                $this->assertCount(1, $sourceField->getAttributes()->all(Logged::class));
            }),
        );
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

    public function testAnnotationsAreDeprecated(): void
    {
        $notice = '#[SourceField(name: "test", annotations: [...])] is deprecated and refused in GraphQLite 9. Pass field attributes as attributes: [...].';
        $noticeForParameters = '#[SourceField(name: "test", annotations: [...])] is deprecated and refused in GraphQLite 9. Pass field attributes as attributes: [...] and parameter attributes as parameterAttributes: ["parameterName" => [...]].';

        $hideParameter = new HideParameter(for: 'foo');
        $this->assertSame([$notice, $noticeForParameters], $this->collectDeprecations(static function () use ($hideParameter): void {
            new SourceField(name: 'test');
            new SourceField(name: 'test', annotations: [new Logged()]);
            new SourceField(name: 'test', annotations: [$hideParameter]);
        }));
        $this->assertContains($notice, $this->collectDeprecations(static function (): void {
            new SourceField(['name' => 'test', 'annotations' => new Logged()]);
        }));
    }
}
