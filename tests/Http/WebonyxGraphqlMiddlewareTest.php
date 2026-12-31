<?php

namespace TheCodingMachine\GraphQLite\Tests\Http;

use GraphQL\Error\Error;
use GraphQL\Executor\ExecutionResult;
use GraphQL\Executor\Promise\Adapter\SyncPromise;
use GraphQL\Executor\Promise\Adapter\SyncPromiseAdapter;
use GraphQL\Executor\Promise\Promise;
use GraphQL\Server\ServerConfig;
use GraphQL\Server\StandardServer;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use GraphQL\Type\Schema;
use GraphQL\Upload\UploadMiddleware;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;
use Laminas\Diactoros\Response\TextResponse;
use Laminas\Diactoros\ResponseFactory;
use Laminas\Diactoros\ServerRequest;
use Laminas\Diactoros\StreamFactory;
use Laminas\Diactoros\Uri;
use TheCodingMachine\GraphQLite\Http\HttpCodeDecider;
use TheCodingMachine\GraphQLite\Http\WebonyxGraphqlMiddleware;
use Throwable;
use function array_map;
use function fopen;
use function fwrite;
use function http_build_query;
use function json_encode;
use function rewind;
use const JSON_UNESCAPED_UNICODE;

class WebonyxGraphqlMiddlewareTest extends TestCase
{
    private const MUTATION = 'mutation { renameBook }';

    private int $renames = 0;

    public function testProcess() : void
    {
        $handler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request) : ResponseInterface
            {
                return new TextResponse('skipped');
            }
        };
        $standardServer = new class extends StandardServer {
            /** @var ExecutionResult|ExecutionResult[]|Promise */
            private $executionResult;
            public function __construct()
            {
                parent::__construct([]);
            }
            /**
             * @param ExecutionResult|ExecutionResult[]|Promise $executionResult
             */
            public function setExecutionResult($executionResult) : void
            {
                $this->executionResult = $executionResult;
            }

            /**
             * @return ExecutionResult|ExecutionResult[]|Promise
             */
            public function executePsrRequest( RequestInterface $request)
            {
                return $this->executionResult;
            }
        };
        $middleware = new WebonyxGraphqlMiddleware(
            new ServerConfig(),
            new ResponseFactory(),
            new StreamFactory(),
            new HttpCodeDecider(),
            '/graphql',
            $standardServer
        );
        $standardServer->setExecutionResult(new ExecutionResult(['foo']));
        $request = $this->createRequest();
        $this->assertSame('skipped', $middleware->process($request, $handler)->getBody()->getContents());
        $request = $this->createRequest()->withHeader('content-type', 'application/graphql');
        $this->assertSame('skipped', $middleware->process($request, $handler)->getBody()->getContents());
        $request = $this->createRequest()->withHeader('content-type', 'application/json');
        $this->assertSame('skipped', $middleware->process($request, $handler)->getBody()->getContents());
        $request = $this->createRequest()->withUri(new Uri('/graphql'));
        $this->assertSame('{"data":["foo"]}', $middleware->process($request, $handler)->getBody()->getContents());
        $request = $this->createRequest()->withUri(new Uri('/graphql'));
        $standardServer->setExecutionResult([new ExecutionResult(['foo']), new ExecutionResult(['bar'])]);
        $this->assertSame(
            '[{"data":["foo"]},{"data":["bar"]}]',
            $middleware->process($request, $handler)->getBody()->getContents()
        );
        $syncPromise = new SyncPromise();
        $request = $this->createRequest()->withUri(new Uri('/graphql'));
        $standardServer->setExecutionResult(new Promise($syncPromise, new SyncPromiseAdapter()));
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Only SyncPromiseAdapter is supported');
        $middleware->process($request, $handler);
    }

    public function testJsonEncodeOptions() : void
    {
        $standardServer = $this->createStub(StandardServer::class);
        $standardServer->method('executePsrRequest')->willReturn(new ExecutionResult(['café 🎉']));
        $handler = $this->createStub(RequestHandlerInterface::class);
        $request = $this->createRequest()->withUri(new Uri('/graphql'));

        $middleware = new WebonyxGraphqlMiddleware(
            new ServerConfig(),
            new ResponseFactory(),
            new StreamFactory(),
            new HttpCodeDecider(),
            handler: $standardServer,
        );
        $this->assertSame(
            json_encode(['data' => ['café 🎉']]),
            (string) $middleware->process($request, $handler)->getBody()
        );

        $middleware = new WebonyxGraphqlMiddleware(
            new ServerConfig(),
            new ResponseFactory(),
            new StreamFactory(),
            new HttpCodeDecider(),
            handler: $standardServer,
            jsonEncodeOptions: JSON_UNESCAPED_UNICODE,
        );
        $this->assertSame(
            '{"data":["café 🎉"]}',
            (string) $middleware->process($request, $handler)->getBody()
        );
    }

    public function testBatchAnswersWithItsHighestStatusCode() : void
    {
        $response = $this->respondTo([
            new ExecutionResult(['foo']),
            new ExecutionResult(null, [new Error('Oops')]),
            new ExecutionResult(['bar']),
        ]);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame(
            '[{"data":["foo"]},{"errors":[{"message":"Oops"}]},{"data":["bar"]}]',
            (string) $response->getBody()
        );
    }

    public function testBatchOfOneIsStillAList() : void
    {
        $response = $this->respondTo([new ExecutionResult(['foo'])]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('[{"data":["foo"]}]', (string) $response->getBody());
    }

    public function testEmptyBatchHasNoStatusCode() : void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to determine HTTP status code');

        $this->respondTo([]);
    }

    #[TestWith(['application/json'])]
    #[TestWith(['Application/JSON; charset=utf-8'])]
    #[TestWith(['application/json;charset=utf-8'])]
    public function testAPostOfJsonIsExecuted(string $contentType) : void
    {
        $response = $this->renameBook($this->createPost(['content-type' => $contentType]));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('{"data":{"renameBook":"renamed"}}', (string) $response->getBody());
        $this->assertSame(1, $this->renames);
    }

    public function testAPostOfTheGraphqlMediaTypeIsPassedOn() : void
    {
        $response = $this->respondTo(
            [new ExecutionResult(['foo'])],
            $this->createPost(['content-type' => 'application/graphql']),
        );

        $this->assertSame(200, $response->getStatusCode());
    }

    /** @param array<string, string> $headers */
    #[DataProvider('provideFormHeaders')]
    public function testAPostOfAnotherMediaTypeIsRefused(array $headers) : void
    {
        $request = $this->createPost($headers);

        foreach ([$request, $request->withParsedBody(['query' => self::MUTATION])] as $post) {
            $response = $this->renameBook($post);

            $this->assertSame(415, $response->getStatusCode());
            $this->assertSame('application/json', $response->getHeaderLine('content-type'));
            $this->assertSame(
                '{"errors":[{"message":"A POST request must have the content type \\"application\\/json\\"."}]}',
                (string) $response->getBody()
            );
        }

        $this->assertSame(0, $this->renames);
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function provideFormHeaders() : iterable
    {
        yield 'text' => [['content-type' => 'text/plain']];
        yield 'text with the allowed type as a parameter' => [['content-type' => 'text/plain; application/json']];
        yield 'text with the allowed type in a list' => [['content-type' => 'text/plain, application/json']];
        yield 'urlencoded' => [['content-type' => 'application/x-www-form-urlencoded']];
        yield 'multipart' => [['content-type' => 'multipart/form-data; boundary=application/graphql']];
        yield 'empty content type' => [['content-type' => '']];
        yield 'no content type' => [[]];
    }

    public function testARefusedPostGoesThroughTheErrorsHandlerAndFormatter() : void
    {
        $handled = [];
        $config = ServerConfig::create([
            'errorFormatter' => static fn (Throwable $error) : array => ['message' => 'Formatted: ' . $error->getMessage()],
            'errorsHandler' => static function (array $errors, callable $formatter) use (&$handled) : array {
                $handled = $errors;

                return array_map($formatter, $errors);
            },
        ]);
        $middleware = new WebonyxGraphqlMiddleware($config, new ResponseFactory(), new StreamFactory(), new HttpCodeDecider());

        $response = $middleware->process($this->createPost([]), $this->createStub(RequestHandlerInterface::class));

        $this->assertSame(415, $response->getStatusCode());
        $this->assertSame(
            '{"errors":[{"message":"Formatted: A POST request must have the content type \\"application\\/json\\"."}]}',
            (string) $response->getBody()
        );
        $this->assertCount(1, $handled);
    }

    public function testAnUploadIsExecutedAfterTheUploadMiddleware() : void
    {
        $request = $this->createPost(['content-type' => 'multipart/form-data; boundary=x'])
            ->withParsedBody(['operations' => json_encode(['query' => self::MUTATION]), 'map' => '{}']);

        $response = $this->renameBook((new UploadMiddleware())->processRequest($request));

        $this->assertSame('{"data":{"renameBook":"renamed"}}', (string) $response->getBody());
    }

    public function testAMutationOverGetIsRefused() : void
    {
        $response = $this->renameBook(new ServerRequest([], [], '/graphql?' . http_build_query(['query' => self::MUTATION]), 'GET'));

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('{"errors":[{"message":"GET supports only query operation"}]}', (string) $response->getBody());
        $this->assertSame(0, $this->renames);
    }

    #[TestWith(['GET'])]
    #[TestWith(['POST'])]
    public function testARequestForAnotherPathIsLeftToTheNextHandler(string $method) : void
    {
        $request = $this->createPost(['content-type' => 'application/graphql'])
            ->withMethod($method)
            ->withParsedBody(['query' => self::MUTATION])
            ->withUri(new Uri('/books'));

        $this->assertSame('skipped', (string) $this->renameBook($request)->getBody());
        $this->assertSame(0, $this->renames);
    }

    /** Processes the request with a schema whose mutation counts its calls */
    private function renameBook(ServerRequestInterface $request) : ResponseInterface
    {
        $config = ServerConfig::create(['schema' => new Schema([
            'query' => new ObjectType(['name' => 'Query', 'fields' => ['book' => Type::string()]]),
            'mutation' => new ObjectType(['name' => 'Mutation', 'fields' => [
                'renameBook' => [
                    'type' => Type::string(),
                    'resolve' => function () : string {
                        $this->renames++;

                        return 'renamed';
                    },
                ],
            ]]),
        ])]);
        $handler = $this->createStub(RequestHandlerInterface::class);
        $handler->method('handle')->willReturn(new TextResponse('skipped'));

        return (new WebonyxGraphqlMiddleware($config, new ResponseFactory(), new StreamFactory(), new HttpCodeDecider()))
            ->process($request, $handler);
    }

    /** @param array<string, string> $headers */
    private function createPost(array $headers) : ServerRequest
    {
        return new ServerRequest([], [], '/graphql', 'POST', (new StreamFactory())->createStream(json_encode(['query' => self::MUTATION])), $headers);
    }

    /** @param list<ExecutionResult> $results */
    private function respondTo(array $results, ServerRequestInterface|null $request = null) : ResponseInterface
    {
        $standardServer = $this->createStub(StandardServer::class);
        $standardServer->method('executePsrRequest')->willReturn($results);

        $middleware = new WebonyxGraphqlMiddleware(
            new ServerConfig(),
            new ResponseFactory(),
            new StreamFactory(),
            new HttpCodeDecider(),
            handler: $standardServer,
        );

        return $middleware->process(
            $request ?? $this->createRequest()->withUri(new Uri('/graphql')),
            $this->createStub(RequestHandlerInterface::class)
        );
    }

    private function createRequest() : ServerRequest
    {
        $data        = [
            'query'     => 'query getMatter($id: String!) {\n matter(id: $id) {\nid\n}\n}',
            'variables' => ['id' => '4d967a0f65224f1685a602cbe4eef667'],
        ];
        $jsonContent = json_encode($data);
        $stream      = fopen('php://memory', 'r+');
        fwrite($stream, $jsonContent);
        rewind($stream);
        return new ServerRequest(
            [],
            [],
            null,
            null,
            $stream,
            []
        );
    }
}
