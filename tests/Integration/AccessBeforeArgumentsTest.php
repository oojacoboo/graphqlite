<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\GraphQL;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments\Caller;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments\Calls;

use function array_column;
use function sprintf;

/** #[Logged] and #[Right] are checked before the arguments of the field are built and before its directives run. */
final class AccessBeforeArgumentsTest extends TestCase
{
    private const NOT_LOGGED = 'You need to be logged to access this field';
    private const NO_RIGHT = 'You do not have sufficient rights to access this field';

    protected function setUp(): void
    {
        Calls::$names = [];
    }

    #[DataProvider('provideRefusedQueries')]
    public function testNothingRunsForARefusedCaller(string $query, bool $isLogged, string $message): void
    {
        $result = $this->execute($query, $isLogged, false);

        $this->assertSame($message, $result['errors'][0]['message'] ?? null);
        $this->assertCount(1, $result['errors']);
        $this->assertSame([], Calls::$names);
    }

    /** @return iterable<string, array{string, bool, string}> */
    public static function provideRefusedQueries(): iterable
    {
        foreach (['existing product' => 1, 'missing product' => 2] as $name => $id) {
            $product = '{id: ' . $id . ', discount: 5}';

            yield 'logged, ' . $name => ['{ logged(product: ' . $product . ') }', false, self::NOT_LOGGED];
            yield 'right, ' . $name => ['{ right(product: ' . $product . ') }', true, self::NO_RIGHT];
            yield 'logged before security, ' . $name => ['{ loggedAndSecurity(product: ' . $product . ') }', false, self::NOT_LOGGED];
            yield 'prefetch, ' . $name => ['{ product { margin(comparedTo: ' . $product . ') } }', false, self::NOT_LOGGED];
            yield 'directive, ' . $name => ['{ wrappedLogged(product: ' . $product . ') }', false, self::NOT_LOGGED];
            yield 'directive on prefetch, ' . $name => ['{ product { wrappedMargin(comparedTo: ' . $product . ') } }', false, self::NOT_LOGGED];
            yield 'directive on input field, ' . $name => ['mutation { addGift(gift: {product: ' . $product . '}) }', false, self::NOT_LOGGED];
            yield 'constructor input field, ' . $name => ['mutation { addReview(review: {product: ' . $product . '}) }', false, self::NOT_LOGGED];
            yield 'property input field, ' . $name => ['mutation { addOrder(order: {product: ' . $product . '}) }', true, self::NO_RIGHT];
            yield 'setter input field, ' . $name => ['mutation { addWish(wish: {product: ' . $product . '}) }', false, self::NOT_LOGGED];
        }

        foreach (['free@example.com', 'taken@example.com'] as $email) {
            yield 'input setter, ' . $email => ['mutation { addContact(contact: {email: "' . $email . '"}) }', false, self::NOT_LOGGED];
        }
    }

    /** @param array<string, mixed> $data */
    #[DataProvider('provideFallbacks')]
    public function testARefusedCallerGetsTheFallback(string $query, array $data): void
    {
        $this->assertSame(['data' => $data], $this->execute($query, false, false));
        $this->assertSame([], Calls::$names);
    }

    /** @return iterable<string, array{string, array<string, mixed>}> */
    public static function provideFallbacks(): iterable
    {
        yield 'factory' => ['{ withFallback(product: {id: 2}) }', ['withFallback' => 'hidden']];
        yield 'prefetch' => ['{ product { marginOrHidden(comparedTo: {id: 2}) } }', ['product' => ['marginOrHidden' => 'hidden']]];
        yield 'directive, existing product' => ['{ wrappedWithFallback(product: {id: 1}) }', ['wrappedWithFallback' => 'hidden']];
        yield 'directive, missing product' => ['{ wrappedWithFallback(product: {id: 2}) }', ['wrappedWithFallback' => 'hidden']];
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string> $calls
     */
    #[DataProvider('provideAdmittedQueries')]
    public function testAnAdmittedCallerIsCheckedOnceBeforeTheArguments(string $query, array $data, array $calls): void
    {
        $this->assertSame(['data' => $data], $this->execute($query, true, true));
        $this->assertSame($calls, Calls::$names);
    }

    /** @return iterable<string, array{string, array<string, mixed>, list<string>}> */
    public static function provideAdmittedQueries(): iterable
    {
        yield 'logged' => ['{ logged(product: {id: 1}) }', ['logged' => 'product 1'], ['logged', 'factory', 'decorator']];
        yield 'right' => ['{ right(product: {id: 1}) }', ['right' => 'product 1'], ['right', 'factory', 'decorator']];
        yield 'both' => [
            '{ withFallback(product: {id: 1}) }',
            ['withFallback' => 'product 1'],
            ['logged', 'right', 'factory', 'decorator'],
        ];
        yield 'prefetch' => [
            '{ product { margin(comparedTo: {id: 1}) } }',
            ['product' => ['margin' => 'as product 1']],
            ['logged', 'factory', 'decorator', 'prefetch'],
        ];
        yield 'constructor input field' => [
            'mutation { addReview(review: {product: {id: 1}}) }',
            ['addReview' => 'product 1'],
            ['logged', 'factory', 'decorator'],
        ];
        yield 'property input field' => [
            'mutation { addOrder(order: {product: {id: 1}}) }',
            ['addOrder' => 'product 1'],
            ['right', 'factory', 'decorator'],
        ];
        yield 'setter input field' => [
            'mutation { addWish(wish: {product: {id: 1}}) }',
            ['addWish' => 'product 1'],
            ['logged', 'factory', 'decorator'],
        ];
        yield 'directive' => [
            '{ wrappedLogged(product: {id: 1}) }',
            ['wrappedLogged' => 'PRODUCT 1'],
            ['logged', 'factory', 'decorator', 'directive'],
        ];
        yield 'directive on input field' => [
            'mutation { addGift(gift: {product: {id: 1}}) }',
            ['addGift' => 'product 1'],
            ['logged', 'factory', 'decorator', 'directive'],
        ];
        yield 'directive that gets the fallback of security' => [
            '{ wrappedSecurity(product: {id: 1}) }',
            ['wrappedSecurity' => 'HIDDEN'],
            ['logged', 'factory', 'decorator', 'directive'],
        ];
    }

    public function testSecurityIsCheckedWithTheArguments(): void
    {
        $result = $this->execute('{ loggedAndSecurity(product: {id: 1}) }', true, false);

        $this->assertSame('Access denied.', $result['errors'][0]['message'] ?? null);
        $this->assertSame(['logged', 'factory', 'decorator'], Calls::$names);
    }

    /** @param array<string, mixed> $data */
    #[DataProvider('provideKeptAnswers')]
    public function testAnAnswerKeptByADirectiveIsNotGivenToARefusedCaller(string $query, array $data): void
    {
        $caller = new Caller(true, true);
        $schema = $this->createSchema($caller);

        $this->assertSame(['data' => $data], GraphQL::executeQuery($schema, sprintf($query, 1))->toArray());

        $caller->isLogged = false;
        foreach ([1, 2] as $id) {
            $result = GraphQL::executeQuery($schema, sprintf($query, $id))->toArray();

            $this->assertSame([self::NOT_LOGGED], array_column($result['errors'] ?? [], 'message'), 'product ' . $id);
            $this->assertArrayNotHasKey('data', $result);
        }
    }

    /** @return iterable<string, array{string, array<string, mixed>}> */
    public static function provideKeptAnswers(): iterable
    {
        yield 'field' => ['{ kept(product: {id: %d}) }', ['kept' => 'product 1']];
        yield 'input field' => ['mutation { addParcel(parcel: {product: {id: %d}}) }', ['addParcel' => 'product 1']];
    }

    #[DataProvider('provideWrappedQueries')]
    public function testAnAdmittedCallerOfAWrappedFieldGetsTheErrorOfAnArgument(string $query): void
    {
        $result = $this->execute($query, true, true);

        $this->assertSame(['No product 2'], array_column($result['errors'] ?? [], 'message'));
    }

    /** @return iterable<string, array{string}> */
    public static function provideWrappedQueries(): iterable
    {
        yield 'field' => ['{ wrappedLogged(product: {id: 2}) }'];
        yield 'prefetch' => ['{ product { wrappedMargin(comparedTo: {id: 2}) } }'];
        yield 'input field' => ['mutation { addGift(gift: {product: {id: 2}}) }'];
    }

    /** @return array<string, mixed> */
    private function execute(string $query, bool $isLogged, bool $hasRight): array
    {
        return GraphQL::executeQuery($this->createSchema(new Caller($isLogged, $hasRight)), $query)->toArray();
    }

    private function createSchema(Caller $caller): Schema
    {
        return (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
            ->prodMode()
            ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments')
            ->setAuthenticationService($caller)
            ->setAuthorizationService($caller)
            ->createSchema();
    }
}
