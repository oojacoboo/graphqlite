<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Directives;

use GraphQL\Type\Definition\Directive as WebonyxDirective;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionEnum;
use ReflectionEnumUnitCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Directives\BuiltIn\Deprecated;
use TheCodingMachine\GraphQLite\Directives\BuiltIn\OneOf;
use TheCodingMachine\GraphQLite\Directives\DirectiveRegistry;
use TheCodingMachine\GraphQLite\Directives\Discovery\DirectiveClassFinder;
use TheCodingMachine\GraphQLite\Directives\EnumTypeDirective;
use TheCodingMachine\GraphQLite\Directives\EnumValueDirective;
use TheCodingMachine\GraphQLite\Directives\Exceptions\InvalidDirectiveException;
use TheCodingMachine\GraphQLite\Directives\ObjectTypeDirective;
use TheCodingMachine\GraphQLite\Directives\TypeSystemDirective;
use TheCodingMachine\GraphQLite\Discovery\Cache\HardClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\InternalFieldDirective;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\Invalid\NoFamilyDirective;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\Invalid\ReservedNameDirective;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\Invalid\UnknownBuiltInDirective;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\Invalid\WebonyxReservedNameDirective;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\MisusedOneOfOnEnum;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\MisusedOneOfOnType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\NoteFieldDirective;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\RevisionInputObjectDirective;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DirectivesIntegration\Directives\TaggedDirective;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DirectivesIntegration\Models\Widget;

use function array_map;

final class DirectiveRegistryTest extends TestCase
{
    public function testRegistersTheBuiltInDirectives(): void
    {
        $registry = $this->registry();

        $this->assertNotNull($registry->definitionFor(OneOf::class));
        $this->assertNotNull($registry->definitionFor(Deprecated::class));
    }

    public function testBuiltInsAreNotAddedToTheSchemaDirectiveList(): void
    {
        // webonyx already declares these, so the registry adds nothing to the schema.
        $registry = $this->registry();

        $this->assertSame([], $registry->webonyxDirectives());
    }

    public function testResolvesBuiltInArguments(): void
    {
        $arguments = $this->registry()->argumentsFor(Deprecated::class);

        $this->assertCount(1, $arguments);
        $this->assertSame('reason', $arguments[0]->name);
    }

    public function testDiscoverIsIdempotent(): void
    {
        $registry = self::buildRegistry();
        $registry->discover();
        $registry->discover();

        $this->assertNotNull($registry->definitionFor(OneOf::class));
    }

    public function testDirectivesOnBuildsTheDirectivesOfTheFamily(): void
    {
        $directives = $this->registry()->directivesOn(new ReflectionClass(Widget::class), ObjectTypeDirective::class);

        $this->assertEquals([new TaggedDirective('primary')], $directives);
    }

    /** @return iterable<string, array{ReflectionClass<object>|ReflectionEnumUnitCase, class-string<TypeSystemDirective>, string}> */
    public static function misplacedDirectiveProvider(): iterable
    {
        yield 'object type' => [new ReflectionClass(MisusedOneOfOnType::class), ObjectTypeDirective::class, 'OBJECT'];
        yield 'enum' => [new ReflectionEnum(MisusedOneOfOnEnum::class), EnumTypeDirective::class, 'ENUM'];
        yield 'enum case' => [new ReflectionEnumUnitCase(MisusedOneOfOnEnum::class, 'Misused'), EnumValueDirective::class, 'ENUM_VALUE'];
    }

    /**
     * @param ReflectionClass<object>|ReflectionEnumUnitCase $element
     * @param class-string<TypeSystemDirective> $family
     */
    #[DataProvider('misplacedDirectiveProvider')]
    public function testDirectivesOnRefusesADirectiveOfAnotherFamily(
        ReflectionClass|ReflectionEnumUnitCase $element,
        string $family,
        string $location,
    ): void {
        $this->expectException(InvalidDirectiveException::class);
        $this->expectExceptionMessage('Directive "' . OneOf::class . '" cannot be used on ' . $location . '; it is declared for INPUT_OBJECT.');

        $this->registry()->directivesOn($element, $family);
    }

    public function testMisplacedDirectiveIsRefusedBeforeAnyIsBuilt(): void
    {
        // Building the first one would fail, because it needs an argument.
        $element = new #[TaggedDirective] #[OneOf] class {
        };

        $this->expectException(InvalidDirectiveException::class);
        $this->expectExceptionMessage('OneOf" cannot be used on OBJECT');

        $this->registry()->directivesOn(new ReflectionClass($element), ObjectTypeDirective::class);
    }

    public function testDiscoversAndRegistersValidDirectives(): void
    {
        $registry = self::buildRegistry([
            InternalFieldDirective::class,
            NoteFieldDirective::class,
            RevisionInputObjectDirective::class,
        ]);
        $registry->discover();

        $webonyx = $registry->webonyxDirectives();
        $this->assertCount(3, $webonyx);

        $byName = [];
        foreach ($webonyx as $directive) {
            $byName[$directive->name] = $directive;
        }

        $this->assertArrayHasKey('internal', $byName);
        $this->assertArrayHasKey('note', $byName);
        $this->assertArrayHasKey('revision', $byName);

        $note = $byName['note'];
        $this->assertTrue($note->isRepeatable);
        $this->assertSame('Attaches a freeform note to a field.', $note->description);
        $this->assertCount(1, $note->args);
        $this->assertSame('text', $note->args[0]->name);
    }

    public function testRejectsCustomDirectiveUsingReservedName(): void
    {
        $registry = self::buildRegistry([ReservedNameDirective::class]);

        $this->expectException(InvalidDirectiveException::class);
        $this->expectExceptionMessageMatches('/reserved/');

        $registry->discover();
    }

    public function testRejectsCustomDirectiveUsingWebonyxReservedName(): void
    {
        // @skip is a webonyx built-in we don't bind.
        $registry = self::buildRegistry([WebonyxReservedNameDirective::class]);

        $this->expectException(InvalidDirectiveException::class);
        // No builtIn: true hint, since a builtIn @skip has no location GraphQLite applies.
        $this->expectExceptionMessageMatches('/reserved for a webonyx\/graphql-php built-in directive\. Pick a different name\.$/');

        $registry->discover();
    }

    /** @return iterable<string, array{class-string<TypeSystemDirective>, string}> */
    public static function invalidDirectiveProvider(): iterable
    {
        yield 'no family interface' => [NoFamilyDirective::class, '/implements none of the interfaces/'];
        yield 'built-in name webonyx does not define' => [UnknownBuiltInDirective::class, '/defines no "@widgetTag" directive/'];
    }

    /** @param class-string<TypeSystemDirective> $directiveClass */
    #[DataProvider('invalidDirectiveProvider')]
    public function testValidatesEachDirectiveItRegisters(string $directiveClass, string $message): void
    {
        $registry = self::buildRegistry([$directiveClass]);

        $this->expectException(InvalidDirectiveException::class);
        $this->expectExceptionMessageMatches($message);

        $registry->discover();
    }

    public function testEmptyRegistryReportsNoDirectives(): void
    {
        $registry = self::buildRegistry([]);
        $registry->discover();

        $this->assertSame([], $registry->webonyxDirectives());
    }

    public function testWebonyxDirectivesIsolatedFromBuiltins(): void
    {
        // Built-ins merge in at the Schema layer, not here.
        $registry = self::buildRegistry([InternalFieldDirective::class]);
        $registry->discover();

        $names = array_map(static fn (WebonyxDirective $d) => $d->name, $registry->webonyxDirectives());
        $this->assertNotContains('skip', $names);
        $this->assertNotContains('include', $names);
        $this->assertNotContains('deprecated', $names);
        $this->assertNotContains('oneOf', $names);
    }

    private function registry(): DirectiveRegistry
    {
        $registry = self::buildRegistry();
        $registry->discover();

        return $registry;
    }

    /** @param list<class-string<TypeSystemDirective>> $classes */
    private static function buildRegistry(array $classes = []): DirectiveRegistry
    {
        $finder = new DirectiveClassFinder(
            new StaticClassFinder($classes),
            new HardClassFinderComputedCache(new Psr16Cache(new ArrayAdapter())),
        );

        return new DirectiveRegistry($finder);
    }
}
