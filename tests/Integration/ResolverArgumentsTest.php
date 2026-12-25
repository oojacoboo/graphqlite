<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use ArrayObject;
use GraphQL\Error\Error;
use GraphQL\Executor\ExecutionResult;
use GraphQL\GraphQL;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use Throwable;
use TheCodingMachine\GraphQLite\Exceptions\GraphQLAggregateException;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Parameters\MissingArgumentException;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ResolverArguments\Book;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ResolverArguments\BookController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ResolverArguments\BookExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ResolverArguments\BookInput;
use TheCodingMachine\GraphQLite\TypeMismatchRuntimeException;

use function array_map;

/** What resolvers, their wrappers and access rules receive, and how arguments that cannot be resolved are reported */
final class ResolverArgumentsTest extends TestCase
{
    protected function tearDown(): void
    {
        BookExtension::$ruleContext = null;
    }

    /** @param list<mixed> $expected The arguments after the source */
    #[DataProvider('provideFields')]
    public function testAWrapperReceivesTheSourceOnceAndEachParameter(string $field, string $query, array $expected, mixed $value): void
    {
        /** @var ArrayObject<int, list<mixed>> $calls */
        $calls = new ArrayObject();
        $middleware = new class ($field, $calls) implements FieldMiddlewareInterface {
            /** @param ArrayObject<int, list<mixed>> $calls */
            public function __construct(private readonly string $field, private readonly ArrayObject $calls)
            {
            }

            public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor
            {
                if ($field->getName() !== $this->field) {
                    return $field;
                }

                $resolver = $field->getResolver();

                return $field->withResolver(function (mixed ...$arguments) use ($resolver): mixed {
                    $this->calls->append($arguments);

                    return $resolver(...$arguments);
                });
            }
        };

        $result = $this->execute($query, $middleware);

        $this->assertSame([], array_map(static fn (Error $error): string => $error->getMessage(), $result->errors));
        $this->assertSame($value, $result->data['books'][1][$field]);
        $this->assertCount(2, $calls);
        $source = $calls[1][0];
        $this->assertInstanceOf(Book::class, $source);
        $this->assertSame('Emma', $source->title);
        $this->assertSame([$source, ...$expected], $calls[1]);
    }

    /** @return iterable<string, array{string, string, list<mixed>, mixed}> */
    public static function provideFields(): iterable
    {
        yield 'type extension' => ['excerpt', '{ books { excerpt(offset: 1, length: 2) } }', [1, 2], 'mm'];
        yield 'external type with prefetched data' => [
            'price',
            '{ books { price(currency: "EUR", discount: 5) } }',
            [['Dune' => 15, 'Emma' => 15], 'EUR'],
            'Emma: 15 EUR',
        ];
    }

    public function testASecurityRuleSeesTheExtendedObjectAndTheDeclaredArguments(): void
    {
        $result = $this->execute('{ books { excerpt(offset: 0, length: 3) } }');

        $this->assertSame(['data' => ['books' => [['excerpt' => 'Dun'], ['excerpt' => 'Emm']]]], $result->toArray());
        $this->assertInstanceOf(Book::class, BookExtension::$ruleContext?->getSource());
        $this->assertSame(['offset' => 0, 'length' => 3], BookExtension::$ruleContext->getArguments());
    }

    public function testAMissingArgumentOfASetterNamesTheField(): void
    {
        $failure = $this->describe('title: "Dune"');

        $this->assertInstanceOf(MissingArgumentException::class, $failure);
        $this->assertSame(
            "Expected argument 'language' was not provided in GraphQL query/mutation/field 'title' used in method '" . BookInput::class . "::setTitle()'"
                . " in GraphQL query/mutation/field 'describe' used in method '" . BookController::class . "::describe()'",
            $failure->getMessage(),
        );
    }

    public function testFailuresForTheClientAreReportedTogether(): void
    {
        $failure = $this->describe('firstPage: {number: 7}, lastPage: {number: 9}');

        $this->assertInstanceOf(GraphQLAggregateException::class, $failure);
        $this->assertSame(
            ['There is no page 7', 'There is no page 9'],
            array_map(static fn (Throwable $exception): string => $exception->getMessage(), $failure->getExceptions()),
        );
    }

    public function testAResultThatIsNoListNamesTheFieldAndTheResolver(): void
    {
        $failure = $this->describe('tags: ["old"]');

        $this->assertInstanceOf(TypeMismatchRuntimeException::class, $failure);
        $this->assertSame(
            'In ' . BookInput::class . '::setTags() (declaring field "tags"): Expected resolved value to be iterable but got "string"',
            $failure->getMessage(),
        );
    }

    private function describe(string $input): Throwable|null
    {
        $result = $this->execute('{ describe(input: {' . $input . '}) }');
        $this->assertCount(1, $result->errors);
        $this->assertInstanceOf(Error::class, $result->errors[0]);

        return $result->errors[0]->getPrevious();
    }

    private function execute(string $query, FieldMiddlewareInterface|null $middleware = null): ExecutionResult
    {
        $factory = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
            ->prodMode()
            ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\ResolverArguments')
            ->setAuthenticationService(new VoidAuthenticationService())
            ->setAuthorizationService(new VoidAuthorizationService());
        if ($middleware !== null) {
            $factory->addFieldMiddleware($middleware);
        }

        return GraphQL::executeQuery($factory->createSchema(), $query, null, new stdClass());
    }
}
