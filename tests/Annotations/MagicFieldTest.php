<?php

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use BadMethodCallException;
use PHPUnit\Framework\TestCase;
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

    public function testAttributes(): void
    {
        $this->assertSame([], $this->collectDeprecations(function (): void {
            $logged = new Logged();
            $unmarked = new Field();
            $magicField = new MagicField([$logged, $unmarked], name: 'test', phpType: 'string');

            $this->assertSame($logged, $magicField->getAttributes()->get(Logged::class));
            $this->assertSame($unmarked, $magicField->getAttributes()->get(Field::class));
            $this->assertSame([], $magicField->getParameterAttributes());
        }));
    }

    public function testAParameterAttributeIsRefused(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('and TheCodingMachine\GraphQLite\Annotations\HideParameter is for a parameter. A magic field has no parameters; remove it.');
        new MagicField([new HideParameter()], name: 'test', phpType: 'string');
    }
}
