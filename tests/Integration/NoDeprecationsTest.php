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
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;
use TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Models\User;

use function array_unique;
use function array_values;
use function json_decode;
use function preg_match;
use function sort;

use const JSON_THROW_ON_ERROR;

/** Code in the form the upgrade guide recommends raises no notice; the deprecated forms raise the ones listed here. */
final class NoDeprecationsTest extends TestCase
{
    use CollectsDeprecations;

    /** The attributes that Fixtures\Integration writes with their old names, but HideParameter, which is only listed in a #[SourceField] */
    private const INTEGRATION_OLD_NAMES = [
        'Autowire',
        'Cost',
        'Decorate',
        'EnumValue',
        'ExtendType',
        'Factory',
        'FailWith',
        'Field',
        'HideIfUnauthorized',
        'InjectUser',
        'Input',
        'Logged',
        'MagicField',
        'Mutation',
        'Prefetch',
        'Query',
        'Right',
        'Security',
        'SourceField',
        'Subscription',
        'Type',
        'UseInputType',
    ];

    /** Every other notice that building and validating the schema of Fixtures\Integration raises. */
    private const INTEGRATION_NOTICES = [
        '#[HideIfUnauthorized] is deprecated and removed in GraphQLite 9, where the field stays in the schema. Remove it, and #[Logged], #[Right] or #[Security] answers with an error instead; or leave the field out with a field middleware that returns null.',
        '#[Input(update: ...)] is deprecated and refused in GraphQLite 9. Write a separate #[Input] class whose optional fields are typed with Undefined and default to Undefined::VALUE, and apply only the values that are not Undefined. A plain PHP default would be published and overwrite what is stored.',
        'Enum "TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\ProductTypeEnum" declares no #[EnumValue] attributes. All cases are exposed for now; GraphQLite 9 refuses the enum. Add #[EnumValue] to every case you want in the schema.',
        'TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types\ExtendedContactOtherType extends type "ContactOther" by name, and its fields are also added to the default type of TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\Contact. GraphQLite 9 only extends the named type. Declare the fields on the class that has the #[Type] of "ContactOther" instead, and on an #[ExtendType(class: ...)] class as well if the default type needs them.',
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

        // The place an old name is found first depends on the order of the files
        $oldNames = [];
        foreach (array_unique($notices) as $position => $notice) {
            if (preg_match('/^#\[TheCodingMachine\\\\GraphQLite\\\\Annotations\\\\(\w+)] on \S+: this name is deprecated/', $notice, $matches) === 1) {
                $oldNames[] = $matches[1];
                unset($notices[$position]);
            }
        }
        sort($oldNames);
        $this->assertSame(self::INTEGRATION_OLD_NAMES, $oldNames);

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
        return (new SchemaFactory($cache, new AutowiringContainer()))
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
