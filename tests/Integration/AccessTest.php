<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\GraphQL;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use stdClass;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use TheCodingMachine\GraphQLite\Annotations;
use TheCodingMachine\GraphQLite\Attributes\Exceptions\MisplacedAccessAttributeException;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\Middlewares\BadExpressionInSecurityException;
use TheCodingMachine\GraphQLite\Middlewares\MissingAuthorizationException;
use TheCodingMachine\GraphQLite\Middlewares\NonBooleanSecurityResultException;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Security\AuthorizationServiceInterface;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\BrokenController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\Hidden\HiddenController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\Hidden\HiddenInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\Hidden\SourceFieldType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\MalformedInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\OnClasses\ArchiveController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\OnClasses\BaseController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\OnClasses\Invoice;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\OnClasses\InvoiceController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\OnClasses\InvoiceInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\OnClasses\Receipt;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\OnClasses\Report;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\SecretController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\SecretInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\UnknownFunctionInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\Vault;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\VaultController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\VaultExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Access\VaultInput;

use function array_keys;
use function array_map;

/**
 * Who gets what from a field with #[Logged], #[Right] and #[Security]
 *
 * {@see AccessOrderTest} covers which of the three is checked first.
 */
final class AccessTest extends TestCase
{
    use CollectsDeprecations;

    private const VALUE = ['value' => 'secret'];
    private const NULL = ['value' => null];
    private const NOT_LOGGED = [MissingAuthorizationException::class, 'You need to be logged to access this field', 401];
    private const NO_RIGHT = [MissingAuthorizationException::class, 'You do not have sufficient rights to access this field', 403];
    private const DENIED = [MissingAuthorizationException::class, 'Access denied.', 403];

    /** Logged in, and the rights of the caller */
    private const CALLERS = [
        'logged out' => [false, false],
        'logged in without the right' => [true, false],
        'logged in with the right' => [true, true],
    ];

    /**
     * The published type, and the answer to each of the callers
     *
     * An input field has the same answers, except that it always throws, as listed after them.
     */
    private const FIELDS = [
        'open' => ['String!', [self::VALUE, self::VALUE, self::VALUE]],
        'logged' => ['String!', [self::NOT_LOGGED, self::VALUE, self::VALUE]],
        'right' => ['String!', [self::NO_RIGHT, self::NO_RIGHT, self::VALUE]],
        'expression' => ['String!', [self::DENIED, self::DENIED, self::VALUE]],
        'rule' => ['String!', [self::DENIED, self::DENIED, self::VALUE]],
        'ruleWithMessage' => [
            'String!',
            [
                [MissingAuthorizationException::class, 'Readers only.', 403],
                [MissingAuthorizationException::class, 'Readers only.', 403],
                self::VALUE,
            ],
        ],
        'loggedRight' => ['String!', [self::NOT_LOGGED, self::NO_RIGHT, self::VALUE]],
        'loggedExpression' => ['String!', [self::NOT_LOGGED, self::DENIED, self::VALUE]],
        'rightRule' => ['String!', [self::NO_RIGHT, self::NO_RIGHT, self::VALUE]],
        'allThree' => ['String!', [self::NOT_LOGGED, self::NO_RIGHT, self::VALUE]],
        'loggedFailWith' => [
            'String!',
            [['value' => 'nothing'], self::VALUE, self::VALUE],
            [self::NOT_LOGGED, self::VALUE, self::VALUE],
        ],
        'loggedFailWithNull' => ['String', [self::NULL, self::VALUE, self::VALUE], [self::NOT_LOGGED, self::VALUE, self::VALUE]],
        'rightFailWithNull' => ['String', [self::NULL, self::NULL, self::VALUE], [self::NO_RIGHT, self::NO_RIGHT, self::VALUE]],
        'loggedRightFailWithNull' => ['String', [self::NULL, self::NULL, self::VALUE], [self::NOT_LOGGED, self::NO_RIGHT, self::VALUE]],
        'expressionFailWithNull' => ['String', [self::NULL, self::NULL, self::VALUE], [self::DENIED, self::DENIED, self::VALUE]],
        'ruleFailWith' => [
            'String!',
            [['value' => 'nothing'], ['value' => 'nothing'], self::VALUE],
            [self::DENIED, self::DENIED, self::VALUE],
        ],
        'ownNull' => ['String', [self::NULL, self::NULL, self::VALUE], [self::DENIED, self::DENIED, self::VALUE]],
        'ownValueBesideFailWith' => [
            'String!',
            [['value' => 'own'], ['value' => 'own'], self::VALUE],
            [self::DENIED, self::DENIED, self::VALUE],
        ],
        'loggedOwnNull' => ['String', [self::NOT_LOGGED, self::NULL, self::VALUE], [self::NOT_LOGGED, self::DENIED, self::VALUE]],
        'rightOwnNull' => ['String', [self::NO_RIGHT, self::NO_RIGHT, self::VALUE]],
        'loggedOwnNullBesideFailWith' => [
            'String',
            [['value' => 'nothing'], self::NULL, self::VALUE],
            [self::NOT_LOGGED, self::DENIED, self::VALUE],
        ],
        'twoSecurities' => [
            'String!',
            [
                [MissingAuthorizationException::class, 'First', 401],
                [MissingAuthorizationException::class, 'Second', 404],
                self::VALUE,
            ],
        ],
        'loggedRuleExpression' => [
            'String!',
            [
                self::NOT_LOGGED,
                [MissingAuthorizationException::class, 'Rule', 403],
                [MissingAuthorizationException::class, 'Expression', 404],
            ],
        ],
        'secondOwnNull' => ['String', [self::DENIED, self::NULL, self::VALUE], [self::DENIED, self::DENIED, self::VALUE]],
        'variables' => ['String!', [self::DENIED, self::DENIED, self::VALUE]],
        'ruleContext' => ['String!', [self::DENIED, self::DENIED, self::VALUE]],
        'user' => ['String!', [self::DENIED, self::VALUE, self::VALUE]],
        'twoRights' => ['String!', [self::NO_RIGHT, self::NO_RIGHT, self::VALUE]],
        'missingSecondRight' => ['String!', [self::NO_RIGHT, self::NO_RIGHT, self::NO_RIGHT]],
    ];

    /** @param array<string, string|null>|array{class-string, string, int} $expected */
    #[DataProvider('provideAnswers')]
    public function testAnswer(string $query, bool $isLogged, bool $hasRight, array $expected): void
    {
        $this->assertAnswer($expected, $this->createSchema($isLogged, $hasRight), $query);
    }

    /** @return iterable<string, array{string, bool, bool, array<string, string|null>|array{class-string, string, int}}> */
    public static function provideAnswers(): iterable
    {
        foreach (self::FIELDS as $field => $row) {
            $queries = [
                'output' => ['{ value: ' . $field . ' }', $row[1]],
                'input' => ['{ value: write(input: {' . $field . ': "secret"}) }', $row[2] ?? $row[1]],
            ];
            foreach ($queries as $side => [$query, $answers]) {
                foreach (array_keys(self::CALLERS) as $position => $caller) {
                    yield $side . ' ' . $field . ', ' . $caller => [$query, ...self::CALLERS[$caller], $answers[$position]];
                }
            }
        }

        $vault = [
            '{ vault { value: property } }' => [self::DENIED, self::VALUE, self::VALUE],
            '{ vault { value: sourceField } }' => [self::NOT_LOGGED, self::VALUE, self::VALUE],
            '{ vault { value: magicField } }' => [self::NO_RIGHT, self::NO_RIGHT, self::VALUE],
            '{ vault { value: extended } }' => [self::DENIED, self::VALUE, self::VALUE],
            '{ vault { value: extended(value: "other") } }' => [self::DENIED, self::DENIED, self::DENIED],
            '{ value: fill(input: {constructorParameter: "secret", property: "secret"}) }' => [self::NOT_LOGGED, self::VALUE, self::VALUE],
            '{ value: fill(input: {constructorParameter: "secret", property: "other"}) }' => [
                self::NOT_LOGGED,
                [MissingAuthorizationException::class, 'Not the same.', 403],
                [MissingAuthorizationException::class, 'Not the same.', 403],
            ],
            '{ value: fill(input: {constructorParameter: "other", property: "other"}) }' => [self::DENIED, self::DENIED, self::DENIED],
        ];
        foreach ($vault as $query => $answers) {
            foreach (array_keys(self::CALLERS) as $position => $caller) {
                yield $query . ', ' . $caller => [$query, ...self::CALLERS[$caller], $answers[$position]];
            }
        }
    }

    public function testAFieldIsNullableWhenARefusalAnswersWithNull(): void
    {
        $published = [];
        $queries = $this->createSchema(false, false)->getQueryType();
        foreach (array_keys(self::FIELDS) as $field) {
            $published[$field] = $queries->getField($field)->getType()->toString();
        }

        $this->assertSame(array_map(static fn (array $row): string => $row[0], self::FIELDS), $published);
    }

    #[TestWith(['{ nonBooleanExpression }', 'evaluated to stdClass'])]
    #[TestWith(['{ write(input: {nonBooleanExpression: "secret"}) }', 'evaluated to stdClass'])]
    #[TestWith(['{ nonBooleanRule }', 'returned string'])]
    #[TestWith(['{ write(input: {nonBooleanRule: "secret"}) }', 'returned string'])]
    public function testACheckHasToAnswerWithABoolean(string $query, string $message): void
    {
        $result = GraphQL::executeQuery($this->createSchema(true, true), $query);

        $this->assertInstanceOf(NonBooleanSecurityResultException::class, $result->errors[0]->getPrevious());
        $this->assertStringContainsString($message, $result->errors[0]->getMessage());
    }

    #[TestWith(['Query', 'malformed', 'is not valid'])]
    #[TestWith(['Query', 'unknownFunction', 'does not exist'])]
    #[TestWith(['MalformedInput', 'value', 'is not valid'])]
    #[TestWith(['UnknownFunctionInput', 'value', 'does not exist'])]
    public function testAnExpressionThatCannotBeParsedFailsTheSchemaBuild(string $type, string $field, string $message): void
    {
        $schema = $this->createSchema(true, true, [BrokenController::class, MalformedInput::class, UnknownFunctionInput::class]);

        $this->expectException(BadExpressionInSecurityException::class);
        $this->expectExceptionMessage($message);
        $schema->getType($type)->getField($field);
    }

    public function testRightNeedsNoAuthenticationService(): void
    {
        $schema = $this->createSchema(null, false);

        $this->assertAnswer(self::NO_RIGHT, $schema, '{ right }');
        $this->assertAnswer(self::NO_RIGHT, $schema, '{ write(input: {right: "secret"}) }');
    }

    #[TestWith(['{ invoice { total } }', '#[Logged] on class ', Invoice::class])]
    #[TestWith(['mutation { addInvoice(invoice: {total: 1}) }', '#[Right] on class ', InvoiceInput::class])]
    #[TestWith(['{ report { total } }', '#[AdminOnly] on class ', Report::class])]
    #[TestWith(['{ archive }', '#[Security] on class ', BaseController::class])]
    public function testAnAccessAttributeOnAClassIsRefused(string $query, string $message, string $className): void
    {
        $message .= $className . ' does not protect its fields. Put it on each method or property it is meant for.';
        $schema = $this->createSchema(true, true, [
            InvoiceController::class,
            ArchiveController::class,
            Invoice::class,
            InvoiceInput::class,
            Receipt::class,
            Report::class,
        ]);

        $this->assertRefused($message, static fn () => GraphQL::executeQuery($schema, $query));
        $this->assertRefused($message, static fn () => GraphQL::executeQuery($schema, $query), 'second request');

        // The author of #[RequiresLogin] allows it on a class
        $this->assertSame(['receipt' => ['total' => 10]], GraphQL::executeQuery($schema, '{ receipt { total } }')->toArray()['data']);
        $this->expectException(MisplacedAccessAttributeException::class);
        $schema->assertValid();
    }

    public function testAnAccessAttributeOnAnAnonymousControllerIsRefused(): void
    {
        $controller = new #[Logged] class {
            #[Query]
            public function email(): string
            {
                return 'kate@example.com';
            }
        };
        $schema = $this->createSchema(true, true, [$controller::class], new AutowiringContainer([$controller::class => $controller]));

        $this->assertRefused('#[Logged] on class class@anonymous in ' . __FILE__, static fn () => GraphQL::executeQuery($schema, '{ email }'));
    }

    #[TestWith(['{ logged }', 'Field "logged" (' . HiddenController::class . '::logged())'])]
    #[TestWith(['{ security }', 'Field "security" (' . HiddenController::class . '::security())'])]
    #[TestWith(['{ alone }', 'Field "alone" (' . HiddenController::class . '::alone())'])]
    #[TestWith(['{ sourceField { secret } }', 'Field "secret" (' . SourceFieldType::class . '::getSecret())'])]
    #[TestWith(['{ write(input: {secret: "a"}) }', 'Field "secret" (' . HiddenInput::class . '::secret)'])]
    public function testHideIfUnauthorizedIsRefused(string $query, string $message): void
    {
        $message .= ' has #[HideIfUnauthorized], which no longer exists.';
        $schema = $this->createSchema(true, true, [
            HiddenController::class,
            HiddenInput::class,
            SourceFieldType::class,
        ]);

        $this->assertRefused($message, static fn () => GraphQL::executeQuery($schema, $query));
        $this->assertRefused($message, static fn () => GraphQL::executeQuery($schema, $query), 'second request');
        $this->assertSame(['open' => 'open'], GraphQL::executeQuery($schema, '{ open }')->toArray()['data']);
    }

    public function testHideIfUnauthorizedIsRefusedUnderItsOldName(): void
    {
        $message = 'Field "oldName" (' . HiddenController::class . '::oldName()) has #[HideIfUnauthorized], which no longer exists.';
        $schema = $this->createSchema(true, true, [HiddenController::class]);

        $notices = $this->collectDeprecations(function () use ($message, $schema): void {
            $this->assertRefused($message, static fn () => GraphQL::executeQuery($schema, '{ oldName }'));
            $this->assertRefused($message, static fn () => GraphQL::executeQuery($schema, '{ oldName }'), 'second request');
        });
        $this->assertCount(1, $notices);
        $this->assertStringStartsWith('#[' . Annotations\HideIfUnauthorized::class . '] on ', $notices[0]);
    }

    private function assertRefused(string $message, callable $execute, string $request = 'first request'): void
    {
        try {
            $execute();
        } catch (MisplacedAccessAttributeException $e) {
            $this->assertStringStartsWith($message, $e->getMessage(), $request);

            return;
        }

        $this->fail('Not refused: ' . $request);
    }

    /** @param array<string, string|null>|array{class-string, string, int} $expected */
    private function assertAnswer(array $expected, Schema $schema, string $query): void
    {
        $result = GraphQL::executeQuery($schema, $query);
        $exception = isset($result->errors[0]) ? $result->errors[0]->getPrevious() ?? $result->errors[0] : null;

        $this->assertSame($expected, $exception === null
            ? $result->data['vault'] ?? $result->data
            : [$exception::class, $exception->getMessage(), $exception->getCode()]);
    }

    /**
     * @param bool|null $isLogged Null for a schema without an authentication service
     * @param list<class-string> $classes
     */
    private function createSchema(
        bool|null $isLogged,
        bool $hasRight,
        array $classes = [
            SecretController::class,
            SecretInput::class,
            VaultController::class,
            Vault::class,
            VaultExtension::class,
            VaultInput::class,
        ],
        ContainerInterface $container = new AutowiringContainer(),
    ): Schema {
        $expressionLanguage = new ExpressionLanguage();
        $expressionLanguage->register(
            'is_owner',
            static fn (): string => 'true',
            static fn (array $variables, string $value): bool => $variables['user']->name === 'Kate' && $value === 'secret',
        );

        $factory = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), $container))
            ->prodMode()
            ->addNamespace('Unused')
            ->setFinder(new StaticClassFinder($classes))
            ->setExpressionLanguage($expressionLanguage)
            ->setAuthorizationService(new class ($hasRight) implements AuthorizationServiceInterface {
                public function __construct(private readonly bool $hasRight)
                {
                }

                public function isAllowed(string $right, mixed $subject = null): bool
                {
                    return $this->hasRight && $right !== 'NEVER';
                }
            });
        if ($isLogged !== null) {
            $factory->setAuthenticationService(new class ($isLogged) implements AuthenticationServiceInterface {
                public function __construct(private readonly bool $isLogged)
                {
                }

                public function isLogged(): bool
                {
                    return $this->isLogged;
                }

                public function getUser(): object|null
                {
                    if (! $this->isLogged) {
                        return null;
                    }

                    $user = new stdClass();
                    $user->name = 'Kate';

                    return $user;
                }
            });
        }

        return $factory->createSchema();
    }
}
