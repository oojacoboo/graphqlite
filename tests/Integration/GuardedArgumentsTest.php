<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\GraphQL;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments\Caller;
use TheCodingMachine\GraphQLite\Tests\Fixtures\GuardedArguments\OrderController;

use function array_column;

/** The client gets the message of a missing argument, which does not tell it the PHP method behind a guarded field */
final class GuardedArgumentsTest extends TestCase
{
    #[DataProvider('provideQueries')]
    public function testTheErrorOfAMissingArgument(string $query, string $message): void
    {
        $caller = new Caller(true, true);
        $schema = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
            ->prodMode()
            ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\GuardedArguments')
            ->setAuthenticationService($caller)
            ->setAuthorizationService($caller)
            ->createSchema();

        $result = GraphQL::executeQuery($schema, $query)->toArray();

        $this->assertSame([$message], array_column($result['errors'] ?? [], 'message'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function provideQueries(): iterable
    {
        $missing = static fn (string $argument, string $field, string $method): string => "Expected argument '" . $argument
            . "' was not provided in GraphQL query/mutation/field '" . $field . "' used in method '" . $method . "'";

        yield 'open' => ['{ open }', $missing('reference', 'open', OrderController::class . '::open()')];
        yield 'logged' => ['{ logged }', $missing('reference', 'logged', '')];
        yield 'right' => ['{ right }', $missing('reference', 'right', '')];
        yield 'security' => ['{ security }', $missing('reference', 'security', '')];
        yield 'input field' => [
            '{ describe(order: {reference: "A1"}) }',
            $missing('prefix', 'reference', '') . " in GraphQL query/mutation/field 'describe' used in method '" . OrderController::class . "::describe()'",
        ];
    }
}
