<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use Closure;
use GraphQL\GraphQL;
use GraphQL\Language\AST\InputValueDefinitionNode;
use GraphQL\Language\AST\Node;
use GraphQL\Language\Parser;
use GraphQL\Language\Printer;
use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\ObjectType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Security\AuthorizationServiceInterface;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder\Trace;
use TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder\TracingMiddleware;

use function assert;

/** The order in which middlewares, access checks, #[Cost] and directives act on a field, and directives on a type. */
final class MiddlewareOrderTest extends TestCase
{
    /** From the outermost resolver wrapper to the resolver */
    private const CALLS = [
        'logged',
        'directive second',
        'directive first',
        'security',
        'middleware two',
        'middleware one',
        'resolver',
    ];

    private bool $isLogged = true;

    protected function setUp(): void
    {
        Trace::$calls = [];
    }

    public function testOutputField(): void
    {
        $schema = $this->createSchema();
        $field = $schema->getQueryType()?->getField('book');
        assert($field instanceof FieldDefinition);

        $this->assertSame(
            "- middleware one\n- middleware two\n- Cost: complexity = 3, multipliers = [], defaultMultiplier = null\n- directive first\n- directive second",
            $field->description,
        );
        $this->assertSame(4, ($field->complexityFn)(1, []));
        $this->assertDirectives('book', ['traced', 'tagged', 'traced'], $field->astNode);

        $this->assertSame(['data' => ['book' => ['title' => 'Dune']]], GraphQL::executeQuery($schema, '{ book { title } }')->toArray());
        $this->assertSame([...self::CALLS, 'middleware two', 'middleware one'], Trace::$calls);
    }

    public function testInputField(): void
    {
        $schema = $this->createSchema();
        $type = $schema->getType('BookInput');
        assert($type instanceof InputObjectType);
        $field = $type->getField('title');

        $this->assertSame("- middleware one\n- middleware two\n- directive first\n- directive second", $field->description);
        $this->assertDirectives('title', ['traced', 'tagged', 'traced'], $field->astNode);

        $result = GraphQL::executeQuery($schema, '{ describe(input: {title: "Emma"}) }')->toArray();
        $this->assertSame(['data' => ['describe' => 'Emma']], $result);
        $this->assertSame([...self::CALLS, 'middleware two', 'middleware one'], Trace::$calls);
    }

    #[DataProvider('provideGuardedQueries')]
    public function testNothingRunsAfterLoggedRefuses(string $query): void
    {
        $this->isLogged = false;
        $result = GraphQL::executeQuery($this->createSchema(), $query)->toArray();

        $this->assertSame('You need to be logged to access this field', $result['errors'][0]['message'] ?? null);
        $this->assertSame(['logged'], Trace::$calls);
    }

    /** @return iterable<string, array{string}> */
    public static function provideGuardedQueries(): iterable
    {
        yield 'output field' => ['{ book { title } }'];
        yield 'input field' => ['{ describe(input: {title: "Emma"}) }'];
    }

    public function testTypes(): void
    {
        $schema = $this->createSchema();

        $book = $schema->getType('Book');
        assert($book instanceof ObjectType);
        $this->assertSame('A book, first, second', $book->description);
        $this->assertDirectives('Book', ['traced', 'tagged', 'traced'], $book->astNode);

        $input = $schema->getType('BookInput');
        assert($input instanceof InputObjectType);
        $this->assertSame('A book to describe, first, second', $input->description);
        $this->assertDirectives('BookInput', ['traced', 'tagged', 'traced'], $input->astNode);

        $author = $schema->getType('AuthorInput');
        assert($author instanceof InputObjectType);
        $this->assertSame(', first', $author->description);
        $this->assertDirectives('AuthorInput', ['traced'], $author->astNode);
    }

    public function testNodeHasTheNameAMiddlewareGaveTheField(): void
    {
        $schema = $this->createSchema($this->createMiddleware(
            'renamed',
            static fn (QueryFieldDescriptor $field) => $field->withName('newName'),
        ));

        $this->assertDirectives('newName', ['traced'], $schema->getQueryType()?->getField('newName')->astNode);
    }

    public function testNodeOfAMiddlewareKeepsItsContentAndGetsTheDirectives(): void
    {
        $node = Parser::fieldDefinition('"From SDL" old(id: ID): Book! @external');
        $schema = $this->createSchema(
            $this->createMiddleware('renamed', static fn (QueryFieldDescriptor $field) => $field->withAstNode($node)),
            $this->createMiddleware('author', static fn (QueryFieldDescriptor $field) => $field->withAstNode($node)),
        );

        $renamed = $schema->getQueryType()?->getField('renamed')->astNode;
        $this->assertDirectives('renamed', ['external', 'traced'], $renamed);
        $this->assertSame("\"From SDL\"\nrenamed(id: ID): Book! @external @traced(name: \"first\")", Printer::doPrint($renamed));

        // A field without a directive has the node as it was given, which adding one to the other field did not change.
        $this->assertSame($node, $schema->getQueryType()?->getField('author')->astNode);
        $this->assertDirectives('old', ['external'], $node);
    }

    public function testNodeOfAnInputFieldMiddlewareKeepsItsContentAndGetsTheDirectives(): void
    {
        $node = Parser::inputValueDefinition('"From SDL" old: String = "a" @external');
        $schema = $this->createFactory()
            ->addInputFieldMiddleware(new class ($node) implements InputFieldMiddlewareInterface {
                public function __construct(private readonly InputValueDefinitionNode $node)
                {
                }

                public function processInputField(InputFieldDescriptor $field): InputFieldDescriptor
                {
                    return $field->withAstNode($this->node);
                }
            })
            ->createSchema();
        $type = $schema->getType('BookInput');
        assert($type instanceof InputObjectType);

        $this->assertSame(
            "\"From SDL\"\ntitle: String = \"a\" @external @traced(name: \"first\") @tagged @traced(name: \"second\")",
            Printer::doPrint($type->getField('title')->astNode),
        );
    }

    public function testComplexityOfAMiddlewareWinsOverCost(): void
    {
        $schema = $this->createSchema($this->createMiddleware(
            'book',
            static fn (QueryFieldDescriptor $field) => $field->withComplexity(static fn (): int => 50),
        ));

        $this->assertSame(50, ($schema->getQueryType()?->getField('book')->complexityFn)(1, []));
    }

    public function testComplexityOfADirectiveWinsOverCost(): void
    {
        $this->assertSame(100, ($this->createSchema()->getQueryType()?->getField('costly')->complexityFn)(1, []));
    }

    public function testNothingRunsAfterAMiddlewareLeavesTheFieldOut(): void
    {
        $seen = [];
        $schema = $this->createSchema(
            $this->createMiddleware('book', static fn (QueryFieldDescriptor $field) => null),
            $this->createMiddleware('book', static function (QueryFieldDescriptor $field) use (&$seen) {
                $seen[] = $field->getName();

                return $field;
            }),
        );

        $this->assertNull($schema->getQueryType()?->findField('book'));
        $this->assertSame([], $seen);
    }

    /** @param list<string> $expected */
    private function assertDirectives(string $name, array $expected, Node|null $node): void
    {
        $this->assertNotNull($node);
        $this->assertSame($name, $node->name->value);

        $names = [];
        foreach ($node->directives as $directive) {
            $names[] = $directive->name->value;
        }

        $this->assertSame($expected, $names);
    }

    private function createSchema(FieldMiddlewareInterface ...$fieldMiddlewares): Schema
    {
        $factory = $this->createFactory();

        foreach ($fieldMiddlewares as $fieldMiddleware) {
            $factory->addFieldMiddleware($fieldMiddleware);
        }

        foreach (['middleware one', 'middleware two'] as $name) {
            $middleware = new TracingMiddleware($name);
            $factory->addFieldMiddleware($middleware)->addInputFieldMiddleware($middleware);
        }

        return $factory->createSchema();
    }

    private function createFactory(): SchemaFactory
    {
        return (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
            ->prodMode()
            ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder')
            ->setAuthenticationService(new class ($this->isLogged) implements AuthenticationServiceInterface {
                public function __construct(private readonly bool $isLogged)
                {
                }

                public function isLogged(): bool
                {
                    Trace::$calls[] = 'logged';

                    return $this->isLogged;
                }

                public function getUser(): object|null
                {
                    return new stdClass();
                }
            })
            ->setAuthorizationService(new class implements AuthorizationServiceInterface {
                public function isAllowed(string $right, mixed $subject = null): bool
                {
                    Trace::$calls[] = 'security';

                    return true;
                }
            });
    }

    /** @param Closure(QueryFieldDescriptor): (QueryFieldDescriptor|null) $change */
    private function createMiddleware(string $fieldName, Closure $change): FieldMiddlewareInterface
    {
        return new class ($fieldName, $change) implements FieldMiddlewareInterface {
            public function __construct(private readonly string $fieldName, private readonly Closure $change)
            {
            }

            public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor|null
            {
                return $field->getName() === $this->fieldName ? ($this->change)($field) : $field;
            }
        };
    }
}
