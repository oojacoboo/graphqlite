<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\GraphQL;
use GraphQL\Type\Introspection;
use GraphQL\Utils\SchemaPrinter;
use Laminas\Diactoros\Response\TextResponse;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\SimpleCache\CacheInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Http\Psr15GraphQLMiddlewareBuilder;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Security\AuthorizationServiceInterface;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;
use TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Models\User;

use function array_unique;
use function array_values;
use function class_exists;
use function json_decode;
use function sort;

use const JSON_THROW_ON_ERROR;

/** Code in the form the upgrade guide recommends raises no notice; the deprecated forms raise the ones listed here. */
final class NoDeprecationsTest extends TestCase
{
    use CollectsDeprecations;

    /** Every notice that building and validating the schema of Fixtures\Integration raises. */
    private const INTEGRATION_NOTICES = [
        'Enum "TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\ProductTypeEnum" is mapped to a GraphQL enum type but declares no #[EnumValue] attributes on any case. Every case is exposed in legacy mode; adding #[EnumValue] to any case switches the enum to opt-in mode, where only annotated cases are exposed and unannotated ones are hidden (mirroring #[Field]\'s opt-in model on classes). Add #[EnumValue] to every case you want exposed. Omit it only from cases you want hidden from the public schema.',
        'Using #[Input(update: ...)] is deprecated and will be removed in a future major version. For partial updates, prefer nullable fields with Undefined to distinguish omitted values from explicit nulls.',
    ];

    #[TestWith([true])]
    #[TestWith([false])]
    public function testRecommendedFormsRaiseNothing(bool $devMode): void
    {
        $cache = new Psr16Cache(new ArrayAdapter());

        foreach (['cold cache', 'warm cache'] as $message) {
            $notices = $this->collectDeprecations(function () use ($cache, $devMode): void {
                $schema = $this->createSchema('NoDeprecations', $cache, $devMode);
                $schema->assertValid();

                $introspection = GraphQL::executeQuery($schema, Introspection::getIntrospectionQuery())->toArray();
                $this->assertArrayNotHasKey('errors', $introspection);

                $builder = new Psr15GraphQLMiddlewareBuilder($schema);
                $builder->getConfig()->setQueryBatching(true);
                $middleware = $builder->createMiddleware();

                $this->assertOperationsWork($middleware);
                $this->assertOperationsWork($middleware);
            });

            $this->assertSame([], $notices, $message);
        }
    }

    public function testNoticesOfTheIntegrationFixtures(): void
    {
        $notices = $this->collectDeprecations(function (): void {
            $this->createSchema('Integration', new Psr16Cache(new ArrayAdapter()), false)->assertValid();
        });

        $notices = array_values(array_unique($notices));
        sort($notices);
        $this->assertSame(self::INTEGRATION_NOTICES, $notices);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testPrintedIntegrationSchemaIsUnchanged(bool $devMode): void
    {
        $this->collectDeprecations(function () use ($devMode): void {
            $schema = $this->createSchema('Integration', new Psr16Cache(new ArrayAdapter()), $devMode);

            $this->assertStringEqualsFile(
                __DIR__ . '/../Fixtures/Integration.graphql',
                SchemaPrinter::doPrint($schema, ['sortTypes' => true, 'sortFields' => true]),
            );
        });
    }

    private function createSchema(string $fixtures, CacheInterface $cache, bool $devMode): Schema
    {
        return (new SchemaFactory($cache, $this->createContainer()))
            ->devMode($devMode)
            ->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\' . $fixtures)
            ->setAuthenticationService(new class implements AuthenticationServiceInterface {
                public function isLogged(): bool
                {
                    return true;
                }

                public function getUser(): object|null
                {
                    return new User();
                }
            })
            ->setAuthorizationService(new class implements AuthorizationServiceInterface {
                public function isAllowed(string $right, mixed $subject = null): bool
                {
                    return $right !== 'SEE_SALES';
                }
            })
            ->createSchema();
    }

    /** The containers of the library are deprecated themselves, hence one of its own. */
    private function createContainer(): ContainerInterface
    {
        return new class implements ContainerInterface {
            /** @var array<string, object> */
            private array $services = [];

            public function get(string $id): object
            {
                return $this->services[$id] ??= new $id();
            }

            public function has(string $id): bool
            {
                return class_exists($id);
            }
        };
    }

    private function assertOperationsWork(MiddlewareInterface $middleware): void
    {
        $book = '{ __typename title genre text summary sales reviewCount reviewed author { name penName initial } }';
        $operations = [
            ['query' => '{ books(filter: {title: "Indiana"}) ' . $book . ' me { name } }'],
            [
                'query' => 'mutation { updateBook(reference: {title: "Indiana"}, input: {title: "Lelia"}) ' . $book . ' }',
            ],
            ['query' => '{ shelf(filter: {title: "Indiana"}) { name reviewCount } publications { title } }'],
        ];
        $handler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new TextResponse('not a GraphQL request');
            }
        };

        $request = new ServerRequest([], [], '/graphql', 'POST', 'php://memory', ['content-type' => 'application/json'], parsedBody: $operations);
        $response = $middleware->process($request, $handler);
        $results = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);

        $expectBook = static fn (string $title, string|null $summary): array => [
            '__typename' => 'Book',
            'title' => $title,
            'genre' => 'Fiction',
            'text' => 'Text of ' . $title,
            'summary' => $summary,
            'sales' => null,
            'reviewCount' => 3,
            'reviewed' => true,
            'author' => ['name' => 'Aurore Dupin', 'penName' => 'George Sand', 'initial' => 'A'],
        ];
        $this->assertSame([
            [
                'data' => [
                    'books' => [$expectBook('Indiana', 'Summary of Indiana'), $expectBook('Valentine', null)],
                    'me' => ['name' => 'reader'],
                ],
            ],
            ['data' => ['updateBook' => $expectBook('Lelia', null)]],
            [
                'data' => [
                    'shelf' => [['name' => 'Shelf of 1', 'reviewCount' => 3]],
                    'publications' => [['title' => 'Indiana']],
                ],
            ],
        ], $results);
    }
}
