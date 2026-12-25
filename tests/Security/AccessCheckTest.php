<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Security;

use Closure;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;
use ReflectionFunction;
use ReflectionMethod;
use stdClass;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotationInterface;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\Annotations\Security;
use TheCodingMachine\GraphQLite\CallableResolver;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\InvalidCallableRuntimeException;
use TheCodingMachine\GraphQLite\Middlewares\MissingAuthorizationException;
use TheCodingMachine\GraphQLite\Middlewares\ServiceResolver;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\Security\AccessCheck;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Security\SecurityExpressionLanguageProvider;
use TheCodingMachine\GraphQLite\Security\SecurityRuleContext;
use TheCodingMachine\GraphQLite\Security\SecurityRuleContextInterface;
use TheCodingMachine\GraphQLite\Security\SecurityRuleMessageInterface;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;

use function class_exists;

/** What the check does with attributes that a fixture cannot carry; AccessTest covers the others on a schema. */
final class AccessCheckTest extends TestCase
{
    public function testAFieldWithoutAccessAttributesNeedsNoCheck(): void
    {
        $this->assertNull($this->createCheck()->forField($this->createField([])));
        $this->assertNull($this->createCheck()->forField($this->createInputField([])));
    }

    /** @param list<MiddlewareAnnotationInterface> $attributes */
    #[DataProvider('provideRefusals')]
    public function testTheAttributeThatRefusesIsReturned(array $attributes, int|null $expected): void
    {
        foreach ([$this->createField($attributes), $this->createInputField($attributes)] as $descriptor) {
            $this->assertSame($expected === null ? null : $attributes[$expected], $this->createCheck()->forField($descriptor)(null, []));
        }
    }

    /** @return iterable<string, array{list<MiddlewareAnnotationInterface>, int|null}> The position of the one that refuses */
    public static function provideRefusals(): iterable
    {
        $allow = static fn (): bool => true;
        $deny = static fn (): bool => false;

        yield 'closure that allows' => [[new Security(rule: $allow)], null];
        yield 'closure that refuses' => [[new Security(rule: $deny)], 0];
        yield 'closure from a callable' => [[new Security(rule: Closure::fromCallable([self::class, 'denyEverything']))], 0];
        yield 'second rule' => [[new Security(rule: $allow), new Security(rule: $deny), new Security(rule: $deny)], 1];
        yield 'expression after a rule' => [[new Security(rule: $allow), new Security('is_logged()')], 1];
        yield 'login first' => [[new Security(rule: $deny), new Right('READ'), new Logged()], 2];
        yield 'right second' => [[new Security(rule: $deny), new Right('READ')], 1];
    }

    /**
     * Rules::allow(...) in an attribute
     *
     * The class is evaluated because PHP before 8.5 cannot compile it, and other tests load every file of this folder.
     */
    #[RequiresPhp('>= 8.5')]
    public function testFirstClassCallableSyntaxIsARule(): void
    {
        if (! class_exists('FirstClassCallableRuleProbe', false)) {
            eval(<<<'PROBE'
                class FirstClassCallableRuleProbe
                {
                    #[\TheCodingMachine\GraphQLite\Annotations\Security(
                        rule: \TheCodingMachine\GraphQLite\Tests\Security\AccessCheckTest::denyEverything(...),
                    )]
                    public function guarded(): string
                    {
                        return 'never';
                    }
                }
                PROBE);
        }

        $security = (new ReflectionMethod('FirstClassCallableRuleProbe', 'guarded'))->getAttributes(Security::class)[0]->newInstance();

        $this->assertSame('denyEverything', (new ReflectionFunction($security->getRule()))->getName());
        $this->assertSame($security, $this->createCheck()->forField($this->createField([$security]))(null, []));
    }

    public static function denyEverything(SecurityRuleContext $context): bool
    {
        return false;
    }

    public function testARuleIsGivenTheContext(): void
    {
        $seen = null;
        $security = new Security(rule: static function (SecurityRuleContextInterface $context) use (&$seen): bool {
            $seen = $context;

            return true;
        });
        $source = new stdClass();
        $field = $this->createField([$security], passesSource: true)
            ->withParameters(['id' => $this->createStub(ParameterInterface::class)]);

        $this->assertNull($this->createCheck()->forField($field)($source, [12]));

        $this->assertInstanceOf(SecurityRuleContext::class, $seen);
        $this->assertSame($source, $seen->source);
        $this->assertSame(['id' => 12], $seen->arguments);
    }

    /** A middleware can add a parameter with a name that PHP refuses, such as "this". */
    public function testArgumentsDoNotReplaceTheUserAndThis(): void
    {
        $user = new stdClass();
        $user->name = 'Kate';
        $source = new stdClass();
        $source->owner = 'Kate';
        $fake = new stdClass();
        $fake->name = 'Mallory';
        $fake->owner = 'Mallory';

        $authenticationService = $this->createStub(AuthenticationServiceInterface::class);
        $authenticationService->method('getUser')->willReturn($user);
        $check = $this->createCheck($authenticationService);
        $security = new Security("user.name == 'Kate' and this.owner == 'Kate'");
        $parameters = ['user' => $this->createStub(ParameterInterface::class), 'this' => $this->createStub(ParameterInterface::class)];

        $descriptors = [
            $this->createField([$security], passesSource: true)->withParameters($parameters),
            $this->createInputField([$security], passesSource: true)->withParameters($parameters),
        ];
        foreach ($descriptors as $descriptor) {
            $this->assertNull($check->forField($descriptor)($source, [$fake, $fake]));
        }
    }

    #[DataProvider('provideVariableNames')]
    public function testAnExpressionCanUseEveryVariable(string $variable): void
    {
        $security = new Security($variable . ' == ' . $variable);

        $this->assertNull($this->createCheck()->forField($this->createField([$security]))(null, []));
        $this->assertNull($this->createCheck()->forField($this->createInputField([$security]))(null, []));
    }

    /** @return iterable<string, array{string}> */
    public static function provideVariableNames(): iterable
    {
        foreach (['user', 'this', 'authorizationService', 'authenticationService'] as $variable) {
            yield $variable => [$variable];
        }
    }

    public function testAFunctionCanBeRegisteredAfterTheSchemaIsBuilt(): void
    {
        $language = new ExpressionLanguage();
        $language->registerProvider(new SecurityExpressionLanguageProvider());
        $this->createCheck(language: $language)->forField($this->createField([new Security("is_granted('READ')")]));

        $language->register('registered_afterwards', static fn (): string => 'true', static fn (array $variables): bool => true);

        $this->assertTrue($language->evaluate('registered_afterwards()'));
    }

    public function testARuleThatCannotBeCalledFailsTheSchemaBuild(): void
    {
        $this->expectException(InvalidCallableRuntimeException::class);
        $this->createCheck()->forField($this->createField([new Security(rule: [self::class, 'missing'])]));
    }

    #[DataProvider('provideExceptions')]
    public function testToException(Logged|Right|Security $refusal, string $message, int $status): void
    {
        $exception = $this->createCheck()->toException($refusal);

        $this->assertInstanceOf(MissingAuthorizationException::class, $exception);
        $this->assertSame($message, $exception->getMessage());
        $this->assertSame($status, $exception->getCode());
    }

    /** @return iterable<string, array{Logged|Right|Security, string, int}> */
    public static function provideExceptions(): iterable
    {
        $rule = new class implements SecurityRuleMessageInterface {
            public function __invoke(SecurityRuleContextInterface $context): bool
            {
                return false;
            }

            public function getRefusalMessage(): string
            {
                return 'From the rule';
            }
        };

        yield 'login' => [new Logged(), 'You need to be logged to access this field', 401];
        yield 'right' => [new Right('READ'), 'You do not have sufficient rights to access this field', 403];
        yield 'expression' => [new Security('is_logged()'), 'Access denied.', 403];
        yield 'rule without a message' => [new Security(rule: self::denyEverything(...)), 'Access denied.', 403];
        yield 'rule with a message' => [new Security(rule: $rule), 'From the rule', 403];
        yield 'message and status of the attribute' => [new Security(rule: $rule, message: 'Mine', statusCode: 404), 'Mine', 404];
        yield 'message of the attribute that reads like the default' => [new Security(rule: $rule, message: 'Access denied.'), 'Access denied.', 403];
    }

    private function createCheck(
        AuthenticationServiceInterface $authenticationService = new VoidAuthenticationService(),
        ExpressionLanguage|null $language = null,
    ): AccessCheck {
        if ($language === null) {
            $language = new ExpressionLanguage();
            $language->registerProvider(new SecurityExpressionLanguageProvider());
        }

        return new AccessCheck(
            $language,
            $authenticationService,
            new VoidAuthorizationService(),
            new CallableResolver(new AutowiringContainer()),
        );
    }

    /** @param list<MiddlewareAnnotationInterface> $attributes */
    private function createField(array $attributes, bool $passesSource = false): QueryFieldDescriptor
    {
        $resolver = new ServiceResolver([new VoidAuthorizationService(), 'isAllowed'], $passesSource);

        return new QueryFieldDescriptor(
            name: 'secret',
            type: Type::string(),
            resolver: $resolver,
            originalResolver: $resolver,
            middlewareAnnotations: new MiddlewareAnnotations($attributes),
        );
    }

    /** @param list<MiddlewareAnnotationInterface> $attributes */
    private function createInputField(array $attributes, bool $passesSource = false): InputFieldDescriptor
    {
        $resolver = new ServiceResolver([new VoidAuthorizationService(), 'isAllowed'], $passesSource);

        return new InputFieldDescriptor(
            name: 'secret',
            type: Type::string(),
            resolver: $resolver,
            originalResolver: $resolver,
            middlewareAnnotations: new MiddlewareAnnotations($attributes),
        );
    }
}
