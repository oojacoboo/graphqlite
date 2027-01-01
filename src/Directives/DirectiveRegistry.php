<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives;

use GraphQL\Type\Definition\Directive as WebonyxDirective;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionEnumUnitCase;
use TheCodingMachine\GraphQLite\AttributeReader;
use TheCodingMachine\GraphQLite\Directives\BuiltIn\Deprecated;
use TheCodingMachine\GraphQLite\Directives\BuiltIn\OneOf;
use TheCodingMachine\GraphQLite\Directives\Discovery\DirectiveClassFinder;
use TheCodingMachine\GraphQLite\Directives\Exceptions\InvalidDirectiveException;

use function array_column;
use function array_key_exists;
use function in_array;
use function is_a;

/**
 * Discovers, validates and holds a schema's directives: the user-defined ones plus the built-ins
 * (`@oneOf`, `@deprecated`).
 */
final class DirectiveRegistry
{
    /** @var array<class-string<TypeSystemDirective>, ResolvedDirective> */
    private array $resolvedByClass = [];

    /** @var array<string, class-string<TypeSystemDirective>> */
    private array $classByName = [];

    /** Attributes we bind to webonyx's built-ins; a custom directive reuses these names only via `builtIn: true`. */
    private const array BUILT_IN_ATTRIBUTES = [
        OneOf::class,
        Deprecated::class,
    ];

    /** webonyx directives we don't bind; no custom directive may take these names. */
    private const array RESERVED_WEBONYX_NAMES = [
        WebonyxDirective::SKIP_NAME,
        WebonyxDirective::INCLUDE_NAME,
        WebonyxDirective::SPECIFIED_BY_NAME,
    ];

    public function __construct(private readonly DirectiveClassFinder $classFinder)
    {
    }

    /** Idempotent. User directives first, so a `builtIn: true` override lands before the bundled copy. */
    public function discover(): void
    {
        foreach ($this->classFinder->findDirectives() as $directiveClass) {
            $this->register($directiveClass);
        }
        foreach (self::BUILT_IN_ATTRIBUTES as $directiveClass) {
            $this->register($directiveClass);
        }
    }

    /** @param class-string<TypeSystemDirective> $directiveClass */
    private function register(string $directiveClass): void
    {
        // Discovery and the built-in list overlap, so a repeat is expected.
        if (isset($this->resolvedByClass[$directiveClass])) {
            return;
        }

        $definition = $directiveClass::definition();

        DirectiveValidator::validate($directiveClass, $definition);

        if (! $definition->builtIn && in_array($definition->name, self::RESERVED_WEBONYX_NAMES, true)) {
            throw InvalidDirectiveException::reservedWebonyxName($definition->name, $directiveClass);
        }

        if (! $definition->builtIn && $this->isReservedBuiltInName($definition->name)) {
            throw InvalidDirectiveException::reservedName($definition->name, $directiveClass);
        }

        if (array_key_exists($definition->name, $this->classByName)) {
            // A builtIn override defers to the already-registered user class; two customs is an error.
            if ($definition->builtIn) {
                return;
            }
            throw InvalidDirectiveException::duplicateName(
                $definition->name,
                $this->classByName[$definition->name],
                $directiveClass,
            );
        }

        $this->resolvedByClass[$directiveClass] = DirectiveResolver::resolve($directiveClass, $definition);
        $this->classByName[$definition->name] = $directiveClass;
    }

    private function isReservedBuiltInName(string $name): bool
    {
        foreach (self::BUILT_IN_ATTRIBUTES as $builtInClass) {
            if ($builtInClass::definition()->name === $name) {
                return true;
            }
        }

        return false;
    }

    /** @return list<WebonyxDirective> */
    public function webonyxDirectives(): array
    {
        $directives = [];
        foreach ($this->resolvedByClass as $resolved) {
            if ($resolved->webonyxDirective === null) {
                continue;
            }
            $directives[] = $resolved->webonyxDirective;
        }

        return $directives;
    }

    /**
     * The argument shape for a directive class.
     *
     * @param class-string<TypeSystemDirective> $directiveClass
     *
     * @return list<ResolvedDirectiveArgument>
     */
    public function argumentsFor(string $directiveClass): array
    {
        $resolved = $this->resolvedByClass[$directiveClass] ?? null;

        return $resolved === null ? [] : $resolved->arguments;
    }

    /**
     * The metadata for a directive class, or null if it isn't registered.
     *
     * @param class-string<TypeSystemDirective> $directiveClass
     */
    public function definitionFor(string $directiveClass): DirectiveDefinition|null
    {
        return ($this->resolvedByClass[$directiveClass] ?? null)?->definition;
    }

    /**
     * The directives of one family on an element, after refusing any that belongs elsewhere
     *
     * @param ReflectionClass<C>|ReflectionEnumUnitCase $element
     * @param class-string<T> $family One of the six interfaces of {@see DirectiveLocation::family()}
     *
     * @return list<T>
     *
     * @throws InvalidDirectiveException
     *
     * @template T of TypeSystemDirective
     * @template C of object
     */
    public function directivesOn(ReflectionClass|ReflectionEnumUnitCase $element, string $family): array
    {
        // By name, before any is built: a misplaced directive is reported, not the error of its constructor or target.
        foreach ($element->getAttributes(TypeSystemDirective::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
            /** @var class-string $directiveClass */
            $directiveClass = $attribute->getName();
            if (! is_a($directiveClass, $family, true)) {
                throw InvalidDirectiveException::notUsableAtLocation(
                    $directiveClass,
                    DirectiveLocation::of($family)[0]->value,
                    array_column(DirectiveLocation::of($directiveClass), 'value'),
                );
            }
        }

        return AttributeReader::all($element, $family);
    }
}
