<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use ArrayObject;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\FieldDefinition;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Middlewares\FieldHandlerInterface;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Security\AuthorizationServiceInterface;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;

/** The order in which the access attributes of one field are checked, and the user's own middlewares run. */
final class AccessOrderTest extends TestCase
{
    private const NOT_LOGGED = 'You need to be logged to access this field';
    private const NO_RIGHT = 'You do not have sufficient rights to access this field';
    private const SECURITY = 'Access denied.';

    #[DataProvider('provideRefusals')]
    public function testLoggedAndRightAreCheckedBeforeSecurity(string $query, bool $isLogged, bool $hasRight, string $message): void
    {
        $result = GraphQL::executeQuery($this->createFactory($isLogged, $hasRight)->createSchema(), $query)->toArray();

        $this->assertSame($message, $result['errors'][0]['message'] ?? null);
    }

    /** @return iterable<string, array{string, bool, bool, string}> */
    public static function provideRefusals(): iterable
    {
        $queries = [
            'query' => ['{ loggedSecret }', '{ rightSecret }'],
            'input field' => ['{ setLoggedSecret(input: {secret: "a"}) }', '{ setRightSecret(input: {secret: "a"}) }'],
        ];

        foreach ($queries as $name => [$logged, $right]) {
            yield $name . ', logged out' => [$logged, false, false, self::NOT_LOGGED];
            yield $name . ', logged in without the right' => [$right, true, false, self::NO_RIGHT];
            yield $name . ', logged in' => [$logged, true, false, self::SECURITY];
            yield $name . ', logged in with the right' => [$right, true, true, self::SECURITY];
        }
    }

    public function testEachCheckHasItsOwnFallback(): void
    {
        $query = '{ secretWithFallbacks }';

        $this->assertSame(
            ['data' => ['secretWithFallbacks' => 'logged']],
            GraphQL::executeQuery($this->createFactory(false, false)->createSchema(), $query)->toArray(),
        );
        $this->assertSame(
            ['data' => ['secretWithFallbacks' => 'security']],
            GraphQL::executeQuery($this->createFactory(true, false)->createSchema(), $query)->toArray(),
        );
    }

    public function testAddedMiddlewaresRunInsideTheAccessChecks(): void
    {
        /** @var ArrayObject<int, string> $calls */
        $calls = new ArrayObject();
        $schema = $this->createFactory(false, false)
            ->addFieldMiddleware($this->createRecordingMiddleware('first', $calls))
            ->addFieldMiddleware($this->createRecordingMiddleware('second', $calls))
            ->createSchema();

        $result = GraphQL::executeQuery($schema, '{ loggedSecret }')->toArray();
        $this->assertSame(self::NOT_LOGGED, $result['errors'][0]['message'] ?? null);
        $this->assertSame([], $calls->getArrayCopy());

        $this->assertSame(['data' => ['open' => 'open']], GraphQL::executeQuery($schema, '{ open }')->toArray());
        $this->assertSame(['second', 'first'], $calls->getArrayCopy());
    }

    private function createFactory(bool $isLogged, bool $hasRight): SchemaFactory
    {
        return (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
            ->prodMode()
            ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\AccessOrder')
            ->setAuthenticationService(new class ($isLogged) implements AuthenticationServiceInterface {
                public function __construct(private readonly bool $isLogged)
                {
                }

                public function isLogged(): bool
                {
                    return $this->isLogged;
                }

                public function getUser(): object|null
                {
                    return $this->isLogged ? new stdClass() : null;
                }
            })
            ->setAuthorizationService(new class ($hasRight) implements AuthorizationServiceInterface {
                public function __construct(private readonly bool $hasRight)
                {
                }

                public function isAllowed(string $right, mixed $subject = null): bool
                {
                    return $this->hasRight;
                }
            });
    }

    /** @param ArrayObject<int, string> $calls */
    private function createRecordingMiddleware(string $name, ArrayObject $calls): FieldMiddlewareInterface
    {
        return new class ($name, $calls) implements FieldMiddlewareInterface {
            /** @param ArrayObject<int, string> $calls */
            public function __construct(private readonly string $name, private readonly ArrayObject $calls)
            {
            }

            public function process(QueryFieldDescriptor $queryFieldDescriptor, FieldHandlerInterface $fieldHandler): FieldDefinition|null
            {
                return $fieldHandler->handle($this->processField($queryFieldDescriptor));
            }

            public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor
            {
                $resolver = $field->getResolver();

                return $field->withResolver(function (mixed ...$args) use ($resolver): mixed {
                    $this->calls->append($this->name);

                    return $resolver(...$args);
                });
            }
        };
    }
}
