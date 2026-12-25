<?php

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use Error;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Annotations\Type;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;

class TypeTest extends TestCase
{
    public function testATypeIsItsOwnClassUnlessItNamesOne(): void
    {
        $type = new Type();
        $this->assertNull($type->getClass());
        $this->assertTrue($type->isSelfType());

        // The class scan looks for the class
        $type = new Type(class: '\App\Missing');
        $this->assertSame('App\Missing', $type->getClass());
        $this->assertFalse($type->isSelfType());
    }

    public function testExternalIsNotAnArgument(): void
    {
        $this->expectException(Error::class);
        $this->expectExceptionMessage('Unknown named parameter $external');
        new Type(...['external' => true]);
    }

    public function testExternalIsRefusedInTheArray(): void
    {
        $this->expectException(GraphQLRuntimeException::class);
        $this->expectExceptionMessage('#[Type(external: ...)] was removed in GraphQLite 9. Remove it: a type is external when it names a class.');
        new Type(['external' => false]);
    }

    public function testDescriptionDefaultsToNull(): void
    {
        $type = new Type([]);
        $this->assertNull($type->getDescription());
    }

    public function testDescriptionFromConstructor(): void
    {
        $type = new Type([], description: 'Explicit description');
        $this->assertSame('Explicit description', $type->getDescription());
    }

    public function testDescriptionFromAttributesArray(): void
    {
        $type = new Type(['description' => 'From attributes']);
        $this->assertSame('From attributes', $type->getDescription());
    }

    public function testDescriptionPreservesEmptyString(): void
    {
        // An empty string is a deliberate "explicit empty" signal that suppresses the docblock
        // fallback further down the pipeline; it must round-trip unchanged through the attribute.
        $type = new Type([], description: '');
        $this->assertSame('', $type->getDescription());
    }
}
