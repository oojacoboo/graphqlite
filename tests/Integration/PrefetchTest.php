<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\Error\Error;
use GraphQL\Executor\ExecutionResult;
use GraphQL\GraphQL;
use GraphQL\Language\AST\DocumentNode;
use GraphQL\Language\Parser;
use GraphQL\Server\Helper;
use GraphQL\Server\OperationParams;
use GraphQL\Server\ServerConfig;
use Laminas\Diactoros\Response\TextResponse;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use stdClass;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Context\Context;
use TheCodingMachine\GraphQLite\Http\Psr15GraphQLMiddlewareBuilder;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Prefetch\Track;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Prefetch\TrackController;

use function array_map;

/** Which objects each call of a prefetch method receives, and how often it is called */
final class PrefetchTest extends TestCase
{
    protected function setUp(): void
    {
        Track::$calls = [];
    }

    public function testAnObjectThatComesUpAgainAtADeeperLevelIsNotPrefetchedAgain(): void
    {
        [$first, $second, $third] = [new Track('first'), new Track('second'), new Track('third')];
        $first->similar = [$second, $third];
        $second->similar = [$first];

        $this->assertData(
            [
                ['plays' => 2, 'similar' => [['plays' => 2], ['plays' => 1]]],
                ['plays' => 2, 'similar' => [['plays' => 2]]],
            ],
            '{ tracks { plays similar { plays } } }',
            [$first, $second],
        );
        $this->assertSame([['first', 'second'], ['third']], Track::$calls);
    }

    public function testAnObjectListedTwiceIsPassedOnce(): void
    {
        $track = new Track('first');

        $this->assertData([['plays' => 2], ['plays' => 2], ['plays' => 2]], '{ tracks { plays } }', [$track, new Track('second'), $track]);
        $this->assertSame([['first', 'second']], Track::$calls);
    }

    public function testAliasesShareACallOnlyWithEqualArguments(): void
    {
        $this->assertData(
            [['a' => 2, 'b' => 2, 'c' => 6], ['a' => 2, 'b' => 2, 'c' => 6]],
            '{ tracks { a: plays(factor: 1) b: plays c: plays(factor: 3) } }',
            [new Track('first'), new Track('second')],
        );
        $this->assertSame([['first', 'second'], ['first', 'second']], Track::$calls);
    }

    public function testAMethodThatReturnsNullIsCalledOnce(): void
    {
        $track = new Track('first');
        $track->similar = [$track];

        $this->assertData(
            [['lyrics' => null, 'similar' => [['lyrics' => null]]], ['lyrics' => null, 'similar' => []]],
            '{ tracks { lyrics similar { lyrics } } }',
            [$track, new Track('second')],
        );
        $this->assertSame([['first', 'second']], Track::$calls);
    }

    public function testAMethodThatFailsIsCalledOnceAndEveryObjectReportsItsError(): void
    {
        $result = $this->execute('{ tracks { rating } }', [new Track('first'), new Track('second'), new Track('third')]);

        $this->assertSame(['tracks' => [['rating' => null], ['rating' => null], ['rating' => null]]], $result->data);
        $this->assertSame(
            [
                ['No ratings', ['tracks', 0, 'rating']],
                ['No ratings', ['tracks', 1, 'rating']],
                ['No ratings', ['tracks', 2, 'rating']],
            ],
            array_map(static fn (Error $error): array => [$error->getPrevious()?->getMessage(), $error->getPath()], $result->errors),
        );
        $this->assertSame([['first', 'second', 'third']], Track::$calls);
    }

    public function testOperationsOfOneBatchWithTheirOwnContextsShareNothing(): void
    {
        $config = ServerConfig::create([
            'schema' => $this->createSchema([new Track('first'), new Track('second')]),
            'context' => static fn (): stdClass => new stdClass(),
            'queryBatching' => true,
        ]);

        $results = (new Helper())->executeBatch($config, [
            OperationParams::create(['query' => '{ tracks { plays } }']),
            OperationParams::create(['query' => '{ tracks { title plays } }']),
        ]);

        $this->assertSame(['tracks' => [['plays' => 2], ['plays' => 2]]], $results[0]->data);
        $this->assertSame(['tracks' => [['title' => 'first', 'plays' => 2], ['title' => 'second', 'plays' => 2]]], $results[1]->data);
        $this->assertSame([['first', 'second'], ['first', 'second']], Track::$calls);
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testRequestsThroughOnePsr15MiddlewareShareNothing(bool $oneContext): void
    {
        $builder = new Psr15GraphQLMiddlewareBuilder($this->createSchema([new Track('first')]));
        $builder->getConfig()->setQueryBatching(true);
        if ($oneContext) {
            $builder->getConfig()->setContext(new Context());
        }

        $middleware = $builder->createMiddleware();
        $handler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new TextResponse('not a GraphQL request');
            }
        };
        $request = new ServerRequest([], [], '/graphql', 'POST', 'php://memory', ['content-type' => 'application/json'], parsedBody: [
            ['query' => '{ tracks { plays } }'],
            ['query' => '{ tracks { plays lyrics } }'],
        ]);

        foreach (['first request', 'second request'] as $message) {
            Track::$calls = [];
            $this->assertSame(
                '[{"data":{"tracks":[{"plays":1}]}},{"data":{"tracks":[{"plays":1,"lyrics":null}]}}]',
                (string) $middleware->process($request, $handler)->getBody(),
                $message,
            );
            $this->assertSame([['first'], ['first'], ['first']], Track::$calls, $message);
        }
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testRequestsForOneKeptDocumentShareNothing(bool $hasContext): void
    {
        $document = Parser::parse('{ tracks { plays } }');
        $builder = new Psr15GraphQLMiddlewareBuilder($this->createSchema([new Track('first')]));
        $middleware = $builder->createMiddleware();
        $builder->getConfig()
            ->setQueryBatching(true)
            ->setContext($hasContext ? new Context() : null)
            ->setPersistedQueryLoader(static fn (string $queryId): DocumentNode => $document);
        $request = new ServerRequest([], [], '/graphql', 'POST', 'php://memory', ['content-type' => 'application/json'], parsedBody: [
            ['queryId' => 'plays'],
            ['queryId' => 'plays'],
        ]);

        foreach (['first request', 'second request'] as $message) {
            Track::$calls = [];
            $this->assertSame(
                '[{"data":{"tracks":[{"plays":1}]}},{"data":{"tracks":[{"plays":1}]}}]',
                (string) $middleware->process($request, $this->createStub(RequestHandlerInterface::class))->getBody(),
                $message,
            );
            $this->assertSame([['first'], ['first']], Track::$calls, $message);
        }
    }

    /**
     * @param list<array<string, mixed>> $expected
     * @param list<Track> $tracks
     */
    private function assertData(array $expected, string $query, array $tracks, object|null $context = null): void
    {
        $result = $this->execute($query, $tracks, $context);

        $this->assertSame([], $result->errors);
        $this->assertSame(['tracks' => $expected], $result->data);
    }

    /** @param list<Track> $tracks */
    private function execute(string $query, array $tracks, object|null $context = null): ExecutionResult
    {
        return GraphQL::executeQuery($this->createSchema($tracks), $query, contextValue: $context ?? new Context());
    }

    /** @param list<Track> $tracks */
    private function createSchema(array $tracks): Schema
    {
        $container = new AutowiringContainer([TrackController::class => new TrackController($tracks)]);

        return (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), $container))
            ->prodMode()
            ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\Prefetch')
            ->createSchema();
    }
}
