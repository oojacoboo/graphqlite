<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Directives;

use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Directives\DirectiveDefinition;
use TheCodingMachine\GraphQLite\Directives\DirectiveLocation;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;

final class DirectiveDefinitionTest extends TestCase
{
    use CollectsDeprecations;

    public function testStoresProvidedFields(): void
    {
        $definition = new DirectiveDefinition(
            name: 'audit',
            locations: [DirectiveLocation::FIELD_DEFINITION, DirectiveLocation::INPUT_FIELD_DEFINITION],
            description: 'Audit log marker',
        );

        $this->assertSame('audit', $definition->name);
        $this->assertSame([DirectiveLocation::FIELD_DEFINITION, DirectiveLocation::INPUT_FIELD_DEFINITION], $definition->locations);
        $this->assertSame('Audit log marker', $definition->description);
    }

    public function testDefaultsDescriptionToNull(): void
    {
        $definition = new DirectiveDefinition(
            name: 'noop',
            locations: [DirectiveLocation::OBJECT],
        );

        $this->assertNull($definition->description);
    }

    public function testListedLocationsAreDeprecated(): void
    {
        $this->assertSame(
            [
                'Passing locations to the DirectiveDefinition of "@internal" is deprecated and refused in GraphQLite 9. '
                . 'Leave it out (name description: and builtIn: if you pass them); the locations follow from the interfaces '
                . 'the class implements.',
            ],
            $this->collectDeprecations(static function (): void {
                new DirectiveDefinition('internal', [DirectiveLocation::OBJECT], 'Not for clients');
            }),
        );
    }

    public function testLocationsMayBeLeftOut(): void
    {
        $this->assertSame([], $this->collectDeprecations(function (): void {
            $definition = new DirectiveDefinition(name: 'internal', description: 'Not for clients', builtIn: true);

            $this->assertSame([], $definition->locations);
            $this->assertSame('Not for clients', $definition->description);
            $this->assertTrue($definition->builtIn);
        }));
    }
}
