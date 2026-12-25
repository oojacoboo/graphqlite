<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives;

use GraphQL\Language\AST\ArgumentNode;
use GraphQL\Language\AST\DirectiveNode;
use GraphQL\Language\AST\EnumTypeDefinitionNode;
use GraphQL\Language\AST\EnumValueDefinitionNode;
use GraphQL\Language\AST\FieldDefinitionNode;
use GraphQL\Language\AST\InputObjectTypeDefinitionNode;
use GraphQL\Language\AST\InputValueDefinitionNode;
use GraphQL\Language\AST\NamedTypeNode;
use GraphQL\Language\AST\NameNode;
use GraphQL\Language\AST\NodeList;
use GraphQL\Language\AST\ObjectTypeDefinitionNode;
use GraphQL\Utils\AST;
use ReflectionClass;

/**
 * Builds the AST nodes that carry directive applications on the built schema.
 *
 * Applications live on `astNode->directives` of the definition node (FieldDefinitionNode,
 * InputValueDefinitionNode, etc.), for server-side code that reads the schema and for the
 * `includeAppliedDirectives` option of webonyx's `SchemaPrinter`. Introspection exposes only the
 * definition of a custom directive; `@deprecated` and `@oneOf` show there, and in every printed
 * schema, through the type's own properties. GraphQLite doesn't
 * otherwise set `astNode`, so this builds just enough of the node to carry the directives, with
 * arguments encoded via {@see AST::astFromValue}. A field keeps the node a middleware gave it.
 *
 * @internal
 */
final class DirectiveAstBuilder
{
    public function __construct(private readonly DirectiveRegistry $registry)
    {
    }

    /**
     * @param list<TypeSystemDirective> $directives Directive instances applied to this element.
     *
     * @return list<DirectiveNode>
     */
    public function buildDirectiveNodes(array $directives): array
    {
        $nodes = [];
        foreach ($directives as $directive) {
            $definition = $this->registry->definitionFor($directive::class);
            if ($definition === null) {
                continue;
            }
            $nodes[] = $this->buildDirectiveNode($directive, $definition);
        }
        return $nodes;
    }

    private function buildDirectiveNode(TypeSystemDirective $directive, DirectiveDefinition $definition): DirectiveNode
    {
        $arguments = $this->registry->argumentsFor($directive::class);
        $reflection = new ReflectionClass($directive);

        $argumentNodes = [];
        foreach ($arguments as $argument) {
            if (! $reflection->hasProperty($argument->name)) {
                continue;
            }
            $property = $reflection->getProperty($argument->name);
            $value = $property->getValue($directive);

            $argumentNodes[] = new ArgumentNode([
                'name' => new NameNode(['value' => $argument->name]),
                'value' => AST::astFromValue($value, $argument->type),
            ]);
        }

        return new DirectiveNode([
            'name' => new NameNode(['value' => $definition->name]),
            'arguments' => new NodeList($argumentNodes),
        ]);
    }

    /**
     * @param list<DirectiveNode> $directiveNodes
     * @param FieldDefinitionNode|null $node The node a middleware gave the field; its own directives come first
     */
    public static function buildFieldDefinitionNode(
        string $name,
        array $directiveNodes,
        FieldDefinitionNode|null $node = null,
    ): FieldDefinitionNode {
        return new FieldDefinitionNode([
            'name' => new NameNode(['value' => $name]),
            'type' => $node->type ?? new NamedTypeNode(['name' => new NameNode(['value' => 'Unknown'])]),
            'arguments' => $node->arguments ?? new NodeList([]),
            'directives' => new NodeList([...$node->directives ?? [], ...$directiveNodes]),
            'description' => $node?->description,
            'loc' => $node?->loc,
        ]);
    }

    /**
     * @param list<DirectiveNode> $directiveNodes
     * @param InputValueDefinitionNode|null $node The node a middleware gave the input field; its own directives come first
     */
    public static function buildInputValueDefinitionNode(
        string $name,
        array $directiveNodes,
        InputValueDefinitionNode|null $node = null,
    ): InputValueDefinitionNode {
        return new InputValueDefinitionNode([
            'name' => new NameNode(['value' => $name]),
            'type' => $node->type ?? new NamedTypeNode(['name' => new NameNode(['value' => 'Unknown'])]),
            'defaultValue' => $node?->defaultValue,
            'directives' => new NodeList([...$node->directives ?? [], ...$directiveNodes]),
            'description' => $node?->description,
            'loc' => $node?->loc,
        ]);
    }

    /** @param list<DirectiveNode> $directiveNodes */
    public static function buildObjectTypeDefinitionNode(string $name, array $directiveNodes): ObjectTypeDefinitionNode
    {
        return new ObjectTypeDefinitionNode([
            'name' => new NameNode(['value' => $name]),
            'interfaces' => new NodeList([]),
            'directives' => new NodeList($directiveNodes),
            'fields' => new NodeList([]),
        ]);
    }

    /** @param list<DirectiveNode> $directiveNodes */
    public static function buildInputObjectTypeDefinitionNode(string $name, array $directiveNodes): InputObjectTypeDefinitionNode
    {
        return new InputObjectTypeDefinitionNode([
            'name' => new NameNode(['value' => $name]),
            'directives' => new NodeList($directiveNodes),
            'fields' => new NodeList([]),
        ]);
    }

    /** @param list<DirectiveNode> $directiveNodes */
    public static function buildEnumTypeDefinitionNode(string $name, array $directiveNodes): EnumTypeDefinitionNode
    {
        return new EnumTypeDefinitionNode([
            'name' => new NameNode(['value' => $name]),
            'directives' => new NodeList($directiveNodes),
            'values' => new NodeList([]),
        ]);
    }

    /** @param list<DirectiveNode> $directiveNodes */
    public static function buildEnumValueDefinitionNode(string $name, array $directiveNodes): EnumValueDefinitionNode
    {
        return new EnumValueDefinitionNode([
            'name' => new NameNode(['value' => $name]),
            'directives' => new NodeList($directiveNodes),
        ]);
    }
}
