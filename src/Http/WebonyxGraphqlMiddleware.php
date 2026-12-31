<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Http;

use GraphQL\Error\Error;
use GraphQL\Executor\ExecutionResult;
use GraphQL\Executor\Promise\Promise;
use GraphQL\Server\ServerConfig;
use GraphQL\Server\StandardServer;
use InvalidArgumentException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;
use TheCodingMachine\GraphQLite\Server\PersistedQuery\CopyingPersistedQueryLoader;

use function array_map;
use function explode;
use function in_array;
use function is_array;
use function json_decode;
use function json_encode;
use function json_last_error;
use function json_last_error_msg;
use function max;
use function strtolower;
use function trim;

use const JSON_ERROR_NONE;

final class WebonyxGraphqlMiddleware implements MiddlewareInterface
{
    private StandardServer $standardServer;
    /** @var array<int,string> A browser sends any other type than those of an HTML form cross-site only after a preflight */
    private array $allowedMediaTypes = [
        'application/json',
        'application/graphql',
    ];
    /** @var array<int,string> */
    private array $allowedMethods = [
        'GET',
        'POST',
    ];

    public function __construct(
        private readonly ServerConfig $config,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly StreamFactoryInterface $streamFactory,
        private readonly HttpCodeDeciderInterface $httpCodeDecider,
        private readonly string $graphqlUri = '/graphql',
        StandardServer|null $handler = null,
        private readonly int $jsonEncodeOptions = 0,
    )
    {
        $this->standardServer = $handler ?? new StandardServer($config);
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (! $this->isGraphqlRequest($request)) {
            return $handler->handle($request);
        }

        if ($request->getMethod() === 'POST' && ! $this->isMediaTypeAllowed($request)) {
            $result = new ExecutionResult(null, [new Error('A POST request must have the content type "application/json".')]);
            $result->setErrorFormatter($this->config->getErrorFormatter());
            $result->setErrorsHandler($this->config->getErrorsHandler());

            return $this->getJsonResponse($result->toArray($this->config->getDebugFlag()), 415);
        }

        // Let's json deserialize if this is not already done.
        if (strtolower($request->getMethod()) === 'post' && empty($request->getParsedBody())) {
            $content = $request->getBody()->getContents();
            $data = json_decode($content, true);

            if ($data === false || json_last_error() !== JSON_ERROR_NONE) {
                throw new InvalidArgumentException(json_last_error_msg() . ' in body: "' . $content . '"'); // @codeCoverageIgnore
            }

            $request = $request->withParsedBody($data);
        }

        $loader = $this->config->getPersistedQueryLoader();
        if ($loader !== null && ! $loader instanceof CopyingPersistedQueryLoader) {
            $this->config->setPersistedQueryLoader(new CopyingPersistedQueryLoader($loader));
        }

        $result = $this->standardServer->executePsrRequest($request);

        if ($result instanceof Promise) {
            throw new RuntimeException('Only SyncPromiseAdapter is supported');
        }

        $results = is_array($result) ? $result : [$result];
        $bodies = array_map(fn (ExecutionResult $result) => $result->toArray($this->config->getDebugFlag()), $results);

        return $this->getJsonResponse(is_array($result) ? $bodies : $bodies[0], $this->highestHttpCode($results));
    }

    /** @param array<int,ExecutionResult> $results */
    private function highestHttpCode(array $results): int
    {
        if ($results === []) {
            throw new RuntimeException('Unable to determine HTTP status code');
        }

        return max(array_map($this->httpCodeDecider->decideHttpStatusCode(...), $results));
    }

    private function isGraphqlRequest(ServerRequestInterface $request): bool
    {
        return $this->isMethodAllowed($request) && $this->hasUri($request);
    }

    private function isMethodAllowed(ServerRequestInterface $request): bool
    {
        return in_array($request->getMethod(), $this->allowedMethods, true);
    }

    private function hasUri(ServerRequestInterface $request): bool
    {
        return $this->graphqlUri === $request->getUri()->getPath();
    }

    private function isMediaTypeAllowed(ServerRequestInterface $request): bool
    {
        $mediaType = explode(';', $request->getHeaderLine('content-type'), 2)[0];

        return in_array(strtolower(trim($mediaType)), $this->allowedMediaTypes, true);
    }

    /** @param mixed[] $array */
    private function getJsonResponse(array $array, int $statusCode): ResponseInterface
    {
        $response = $this->responseFactory->createResponse();
        $data = json_encode($array, $this->jsonEncodeOptions);

        if ($data === false || json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidArgumentException(json_last_error_msg()); // @codeCoverageIgnore
        }

        $stream = $this->streamFactory->createStream($data);
        return $response->withBody($stream)
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($statusCode);
    }
}
