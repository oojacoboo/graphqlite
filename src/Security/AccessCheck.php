<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Security;

use Closure;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\ExpressionLanguage\SyntaxError;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Attributes\Security;
use TheCodingMachine\GraphQLite\CallableResolver;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\Middlewares\BadExpressionInSecurityException;
use TheCodingMachine\GraphQLite\Middlewares\MissingAuthorizationException;
use TheCodingMachine\GraphQLite\Middlewares\NonBooleanSecurityResultException;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use Throwable;

use function array_combine;
use function array_keys;
use function array_map;
use function is_bool;

/**
 * Decides whether the caller may use a field, from its #[Logged], #[Right] and #[Security] attributes
 *
 * @internal
 */
final class AccessCheck
{
    /** What {@see getVariables()} adds to the arguments; building it to find the names would ask for the user too early */
    private const array VARIABLE_NAMES = ['user', 'this', 'authorizationService', 'authenticationService'];

    public function __construct(
        private readonly ExpressionLanguage $language,
        private readonly AuthenticationServiceInterface $authenticationService,
        private readonly AuthorizationServiceInterface $authorizationService,
        private readonly CallableResolver $callableResolver,
    ) {
    }

    /**
     * The first attribute that refuses, in the order Logged, every Right, every Security
     *
     * @return (Closure(object|null $source, array<int|string, mixed> $arguments, bool $isCallerAdmitted=): (Logged|Right|Security|null))|null
     *     Null when the field carries none of the three. A caller that {@see forCaller()} let through is admitted, and
     *     is only checked against Security.
     *
     * @throws BadExpressionInSecurityException for an expression that cannot be parsed.
     */
    public function forField(QueryFieldDescriptor|InputFieldDescriptor $descriptor): Closure|null
    {
        $attributes = $descriptor->getAttributes();
        $securities = $attributes->all(Security::class);
        if ($attributes->get(Logged::class) === null && $attributes->all(Right::class) === [] && $securities === []) {
            return null;
        }

        $findCallerRefusal = $this->forCaller($descriptor);
        $securityChecks = array_map(fn (Security $security): Closure => $this->forSecurity($security, $descriptor), $securities);

        return static function (object|null $source, array $arguments, bool $isCallerAdmitted = false) use ($findCallerRefusal, $securities, $securityChecks, $descriptor): Logged|Right|Security|null {
            $refusal = $isCallerAdmitted ? null : $findCallerRefusal();
            if ($refusal !== null || $securities === []) {
                return $refusal;
            }

            $executionSource = $descriptor->getOriginalResolver()->executionSource($source);
            $namedArguments = self::nameArguments($descriptor, $arguments);
            foreach ($securities as $position => $security) {
                if (! $securityChecks[$position]($executionSource, $namedArguments)) {
                    return $security;
                }
            }

            return null;
        };
    }

    /**
     * The first Logged or Right that refuses, which takes none of the field's arguments to know
     *
     * @return Closure(): (Logged|Right|null)
     */
    public function forCaller(QueryFieldDescriptor|InputFieldDescriptor $descriptor): Closure
    {
        $logged = $descriptor->getAttributes()->get(Logged::class);
        $rights = $descriptor->getAttributes()->all(Right::class);

        return function () use ($logged, $rights): Logged|Right|null {
            if ($logged !== null && ! $this->authenticationService->isLogged()) {
                return $logged;
            }

            foreach ($rights as $right) {
                if (! $this->authorizationService->isAllowed($right->getName())) {
                    return $right;
                }
            }

            return null;
        };
    }

    /** 401 for Logged, 403 for Right, the attribute's or the rule's own message and status for Security */
    public function toException(Logged|Right|Security $refusal): MissingAuthorizationException
    {
        if ($refusal instanceof Logged) {
            return MissingAuthorizationException::unauthorized();
        }

        if ($refusal instanceof Right) {
            return MissingAuthorizationException::forbidden();
        }

        $rule = $refusal->getRule();
        $message = ! $refusal->hasMessage() && $rule instanceof SecurityRuleMessageInterface
            ? $rule->getRefusalMessage()
            : $refusal->getMessage();

        return new MissingAuthorizationException($message, $refusal->getStatusCode());
    }

    /** @return Closure(object|null $source, array<string, mixed> $arguments): bool */
    private function forSecurity(Security $security, QueryFieldDescriptor|InputFieldDescriptor $descriptor): Closure
    {
        $rule = $security->getRule();
        if ($rule !== null) {
            [$callable] = $this->callableResolver->resolve($rule);

            return function (object|null $source, array $arguments) use ($callable, $rule, $descriptor): bool {
                $isAllowed = $callable(new SecurityRuleContext(
                    $this->authenticationService->getUser(),
                    $source,
                    $arguments,
                    $this->authenticationService,
                    $this->authorizationService,
                ));

                return is_bool($isAllowed)
                    ? $isAllowed
                    : throw NonBooleanSecurityResultException::fromRule($rule, $descriptor, $isAllowed);
            };
        }

        $expression = $security->getExpression();
        $this->lint($expression, $descriptor);

        return function (object|null $source, array $arguments) use ($expression, $descriptor): bool {
            try {
                $isAllowed = $this->language->evaluate($expression, $this->getVariables($source, $arguments));
            } catch (Throwable $e) {
                throw BadExpressionInSecurityException::wrapException($e, $descriptor);
            }

            return is_bool($isAllowed)
                ? $isAllowed
                : throw NonBooleanSecurityResultException::fromExpression($expression, $descriptor, $isAllowed);
        };
    }

    /** Parses the expression while the schema is built, so that a mistake in it does not wait for a request */
    private function lint(string $expression, QueryFieldDescriptor|InputFieldDescriptor $descriptor): void
    {
        // A clone, because an ExpressionLanguage that has parsed something refuses further functions.
        $linter = clone $this->language;

        try {
            // lint() only exists from Symfony 6.1 on
            $linter->parse($expression, [...self::VARIABLE_NAMES, ...array_keys($descriptor->getParameters())]);
        } catch (SyntaxError $e) {
            throw BadExpressionInSecurityException::fromSyntaxError($e, $descriptor, $expression);
        }
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function getVariables(object|null $source, array $arguments): array
    {
        // The real user and "this" win over arguments of the same name
        return [
            'user' => $this->authenticationService->getUser(),
            'this' => $source,
            'authorizationService' => $this->authorizationService, // Read by is_granted()
            'authenticationService' => $this->authenticationService, // Read by is_logged()
        ] + $arguments;
    }

    /**
     * @param array<int|string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private static function nameArguments(QueryFieldDescriptor|InputFieldDescriptor $descriptor, array $arguments): array
    {
        $names = array_keys($descriptor->getParameters());

        return $names === [] ? [] : array_combine($names, $arguments);
    }
}
