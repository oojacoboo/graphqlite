<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Attributes;

use ArgumentCountError;
use BadMethodCallException;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\HideParameter;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\MagicField;

class MagicFieldTest extends TestCase
{
    public function testANameIsRequired(): void
    {
        $this->expectException(ArgumentCountError::class);
        new MagicField(phpType: 'string');
    }

    public function testATypeIsRequired(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage(
            "The #[MagicField] attribute must be passed an output type or a php type.
                For instance: #[MagicField(name: 'phone', outputType: 'String!')]
                or #[MagicField(name: 'phone', phpType: 'string')]",
        );
        new MagicField(name: 'test', attributes: [new Field()]);
    }

    public function testTwoTypesAreRefused(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage(
            "In a #[MagicField] attribute, you cannot use the outputType and the phpType at the
                same time. For instance: #[MagicField(name: 'phone', outputType: 'String!')]
                or #[MagicField(name: 'phone', phpType: 'string')]",
        );
        new MagicField(name: 'test', phpType: 'string', outputType: 'String!');
    }

    public function testAttributes(): void
    {
        $logged = new Logged();
        $unmarked = new Field();
        $magicField = new MagicField(name: 'test', phpType: 'string', attributes: [$logged, $unmarked]);

        $this->assertSame($logged, $magicField->getAttributes()->get(Logged::class));
        $this->assertSame($unmarked, $magicField->getAttributes()->get(Field::class));
        $this->assertSame([], $magicField->getParameterAttributes());
    }

    public function testAParameterAttributeIsRefused(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('The attributes of #[MagicField(name: "test")] must be attributes of the field, and TheCodingMachine\GraphQLite\Attributes\HideParameter is for a parameter. A magic field has no parameters; remove it. If a field middleware reads it, add Attribute::TARGET_METHOD to its targets instead.');
        new MagicField(name: 'test', phpType: 'string', attributes: [new HideParameter()]);
    }
}
