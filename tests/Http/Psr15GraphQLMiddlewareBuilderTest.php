<?php

namespace TheCodingMachine\GraphQLite\Tests\Http;

use Closure;
use GraphQL\Executor\ExecutionResult;
use GraphQL\Server\ServerConfig;
use GraphQL\Type\Schema;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use Symfony\Component\Cache\Simple\ArrayCache;
use TheCodingMachine\GraphQLite\AggregateQueryProvider;
use TheCodingMachine\GraphQLite\Context\Context;
use TheCodingMachine\GraphQLite\Http\HttpCodeDecider;
use TheCodingMachine\GraphQLite\Http\Psr15GraphQLMiddlewareBuilder;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewarePipe;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;
use Laminas\Diactoros\Response\TextResponse;
use Laminas\Diactoros\ResponseFactory;
use Laminas\Diactoros\ServerRequest;
use Laminas\Diactoros\StreamFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use function fopen;
use function fwrite;
use function json_decode;
use function json_encode;
use function rewind;
use const JSON_UNESCAPED_UNICODE;

class Psr15GraphQLMiddlewareBuilderTest extends TestCase
{

    public function testCreateMiddleware()
    {
        $container = new BasicAutoWiringContainer(new EmptyContainer());
        $cache = new Psr16Cache(new ArrayAdapter());

        $factory = new SchemaFactory($cache, $container);
        $factory->setAuthenticationService(new VoidAuthenticationService());
        $factory->setAuthorizationService(new VoidAuthorizationService());
        $factory->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\Integration');

        $schema = $factory->createSchema();

        $middlewareBuilder = new Psr15GraphQLMiddlewareBuilder($schema);
        $middlewareBuilder->setConfig($middlewareBuilder->getConfig());
        $middlewareBuilder->setHttpCodeDecider(new HttpCodeDecider());
        $middlewareBuilder->setStreamFactory(new StreamFactory());
        $middlewareBuilder->setResponseFactory(new ResponseFactory());
        $middlewareBuilder->setUrl('/foobar');

        $handler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request) : ResponseInterface
            {
                return new TextResponse('skipped');
            }
        };

        $middleware = $middlewareBuilder->createMiddleware();
        $request = $this->createRequest();
        $content = $middleware->process($request, $handler)->getBody()->getContents();
        $data = json_decode($content, true)['data'];
        $this->assertSame('Joe', $data['contacts'][0]['name']);
    }

    public function testEachOperationGetsItsOwnContext(): void
    {
        $middlewareBuilder = new Psr15GraphQLMiddlewareBuilder(new Schema([]));
        $this->assertInstanceOf(Context::class, $middlewareBuilder->getConfig()->getContext());

        $middlewareBuilder->createMiddleware();
        $createContext = $middlewareBuilder->getConfig()->getContext();

        $this->assertInstanceOf(Closure::class, $createContext);
        $this->assertInstanceOf(Context::class, $createContext());
        $this->assertNotSame($createContext(), $createContext());

        $middlewareBuilder->createMiddleware();
        $this->assertSame($createContext, $middlewareBuilder->getConfig()->getContext());
    }

    public function testAContextOfTheAppIsKept(): void
    {
        $context = new Context();
        $middlewareBuilder = new Psr15GraphQLMiddlewareBuilder(new Schema([]));
        $middlewareBuilder->getConfig()->setContext($context);
        $middlewareBuilder->createMiddleware();
        $this->assertSame($context, $middlewareBuilder->getConfig()->getContext());

        $middlewareBuilder = new Psr15GraphQLMiddlewareBuilder(new Schema([]));
        $middlewareBuilder->setConfig(new ServerConfig());
        $middlewareBuilder->createMiddleware();
        $this->assertNull($middlewareBuilder->getConfig()->getContext());
    }

    public function testSetJsonEncodeOptions() : void
    {
        $middlewareBuilder = new Psr15GraphQLMiddlewareBuilder(new Schema([]));
        $this->assertSame($middlewareBuilder, $middlewareBuilder->setJsonEncodeOptions(JSON_UNESCAPED_UNICODE));

        $middleware = $middlewareBuilder->createMiddleware();

        $property = new ReflectionProperty($middleware, 'jsonEncodeOptions');
        $this->assertSame(JSON_UNESCAPED_UNICODE, $property->getValue($middleware));
    }

    private function createRequest() : ServerRequest
    {
        $data        = [
            'query'     => "{\n contacts {\nname\n}\n}",
            'variables' => ['id' => '4d967a0f65224f1685a602cbe4eef667'],
        ];
        $jsonContent = json_encode($data);
        $stream      = fopen('php://memory', 'rb+');
        fwrite($stream, $jsonContent);
        rewind($stream);
        return new ServerRequest(
            [],
            [],
            '/foobar',
            'POST',
            $stream,
            [
                'content-type' => 'application/json'
            ]
        );
    }
}
