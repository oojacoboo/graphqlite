<?php

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use BadMethodCallException;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Annotations\Autowire;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\HideParameter;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\MagicField;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;

class MagicFieldTest extends TestCase
{
    use CollectsDeprecations;

    public function testExceptionInConstruct(): void
    {
        $this->expectException(BadMethodCallException::class);
        new MagicField([]);
    }

    public function testExceptionInConstruct2(): void
    {
        $this->expectException(BadMethodCallException::class);
        new MagicField(['name'=>'test', 'outputType'=>'String!', 'annotations'=>new Field()]);
    }

    public function testExceptionInConstruct3(): void
    {
        $this->expectException(BadMethodCallException::class);
        new MagicField(['name'=>'test', 'phpType'=>'string', 'outputType'=>'String!']);
    }

    public function testAnnotations(): void
    {
        $magicField = new MagicField(['name'=>'test', 'outputType'=>'String!', 'annotations'=>[new Logged(), new Autowire(['for'=>'foo'])]]);

        $this->assertNotEmpty($magicField->getMiddlewareAnnotations()->getAnnotationsByType(Logged::class));
        $this->assertNotEmpty($magicField->getParameterAnnotations()['foo']->getAnnotationsByType(Autowire::class));
    }

	public function testAnnotationsFromParameter(): void
	{
		$magicField = new MagicField(name: 'test', outputType: 'String!', annotations: [new Logged(), new Autowire(['for'=>'foo'])]);

		$this->assertNotEmpty($magicField->getMiddlewareAnnotations()->getAnnotationsByType(Logged::class));
		$this->assertNotEmpty($magicField->getParameterAnnotations()['foo']->getAnnotationsByType(Autowire::class));
	}

    public function testAttributes(): void
    {
        $this->assertSame([], $this->collectDeprecations(function (): void {
            $logged = new Logged();
            $unmarked = new Field();
            $magicField = new MagicField([$logged, $unmarked], name: 'test', phpType: 'string');

            $this->assertSame($logged, $magicField->getAttributes()->get(Logged::class));
            $this->assertSame($unmarked, $magicField->getAttributes()->get(Field::class));
            $this->assertSame([$logged], $magicField->getMiddlewareAnnotations()->getAnnotationsByType(Logged::class));
        }));
    }

    public function testAParameterAttributeIsRefused(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('and TheCodingMachine\GraphQLite\Annotations\HideParameter is for a parameter. A magic field has no parameters; remove it.');
        new MagicField([new HideParameter()], name: 'test', phpType: 'string');
    }

    public function testAnnotationsAreDeprecated(): void
    {
        $this->assertSame(
            ['#[MagicField(name: "test", annotations: [...])] is deprecated and refused in GraphQLite 9. Pass field attributes as attributes: [...].'],
            $this->collectDeprecations(static function (): void {
                new MagicField(name: 'test', phpType: 'string', annotations: [new Logged()]);
            }),
        );
    }
}
