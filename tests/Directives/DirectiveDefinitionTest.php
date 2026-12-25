<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Directives;

use Error;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Directives\DirectiveDefinition;
use TheCodingMachine\GraphQLite\Directives\DirectiveLocation;
use TypeError;

final class DirectiveDefinitionTest extends TestCase
{
    public function testStoresProvidedFields(): void
    {
        $definition = new DirectiveDefinition('audit', 'Audit log marker', true);

        $this->assertSame('audit', $definition->name);
        $this->assertSame('Audit log marker', $definition->description);
        $this->assertTrue($definition->builtIn);
    }

    public function testDefaults(): void
    {
        $definition = new DirectiveDefinition(name: 'noop');

        $this->assertNull($definition->description);
        $this->assertFalse($definition->builtIn);
    }

    public function testNamedLocationsAreRefused(): void
    {
        $this->expectException(Error::class);
        $this->expectExceptionMessage('Unknown named parameter $locations');

        new DirectiveDefinition(name: 'internal', locations: [DirectiveLocation::OBJECT]);
    }

    public function testPositionalLocationsAreRefused(): void
    {
        $this->expectException(TypeError::class);

        new DirectiveDefinition('internal', [DirectiveLocation::OBJECT]);
    }
}
