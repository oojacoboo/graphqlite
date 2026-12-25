<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access;

use TheCodingMachine\GraphQLite\Annotations\FailWith;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\Annotations\Security;

/** Every access rule on an output field; {@see SecretInput} has the same ones on its fields. */
class SecretController
{
    #[Query]
    public function write(SecretInput $input): string
    {
        return $input->secret;
    }

    public function accepts(string $value): bool
    {
        return $value === 'secret';
    }

    #[Query]
    #[FailWith(null)]
    public function open(): string
    {
        return 'secret';
    }

    #[Query]
    #[Logged]
    public function logged(): string
    {
        return 'secret';
    }

    #[Query]
    #[Right('READ')]
    public function right(): string
    {
        return 'secret';
    }

    #[Query]
    #[Security("is_granted('READ')")]
    public function expression(): string
    {
        return 'secret';
    }

    #[Query]
    #[Security(rule: [AccessRules::class, 'canRead'])]
    public function rule(): string
    {
        return 'secret';
    }

    #[Query]
    #[Security(rule: new RuleWithMessage())]
    public function ruleWithMessage(): string
    {
        return 'secret';
    }

    #[Query]
    #[Logged]
    #[Right('READ')]
    public function loggedRight(): string
    {
        return 'secret';
    }

    #[Query]
    #[Logged]
    #[Security("is_granted('READ')")]
    public function loggedExpression(): string
    {
        return 'secret';
    }

    #[Query]
    #[Right('READ')]
    #[Security(rule: [AccessRules::class, 'canRead'])]
    public function rightRule(): string
    {
        return 'secret';
    }

    #[Query]
    #[Security("is_granted('READ')")]
    #[Right('READ')]
    #[Logged]
    public function allThree(): string
    {
        return 'secret';
    }

    #[Query]
    #[Logged]
    #[FailWith('nothing')]
    public function loggedFailWith(): string
    {
        return 'secret';
    }

    #[Query]
    #[Logged]
    #[FailWith(null)]
    public function loggedFailWithNull(): string
    {
        return 'secret';
    }

    #[Query]
    #[Right('READ')]
    #[FailWith(null)]
    public function rightFailWithNull(): string
    {
        return 'secret';
    }

    #[Query]
    #[Logged]
    #[Right('READ')]
    #[FailWith(null)]
    public function loggedRightFailWithNull(): string
    {
        return 'secret';
    }

    #[Query]
    #[Security("is_granted('READ')")]
    #[FailWith(null)]
    public function expressionFailWithNull(): string
    {
        return 'secret';
    }

    #[Query]
    #[Security(rule: [AccessRules::class, 'canRead'])]
    #[FailWith('nothing')]
    public function ruleFailWith(): string
    {
        return 'secret';
    }

    #[Query]
    #[Security("is_granted('READ')", failWith: null)]
    public function ownNull(): string
    {
        return 'secret';
    }

    #[Query]
    #[Security("is_granted('READ')", failWith: 'own')]
    #[FailWith('nothing')]
    public function ownValueBesideFailWith(): string
    {
        return 'secret';
    }

    #[Query]
    #[Logged]
    #[Security("is_granted('READ')", failWith: null)]
    public function loggedOwnNull(): string
    {
        return 'secret';
    }

    #[Query]
    #[Right('READ')]
    #[Security('is_logged()', failWith: null)]
    public function rightOwnNull(): string
    {
        return 'secret';
    }

    #[Query]
    #[Logged]
    #[Security("is_granted('READ')", failWith: null)]
    #[FailWith('nothing')]
    public function loggedOwnNullBesideFailWith(): string
    {
        return 'secret';
    }

    #[Query]
    #[Security('is_logged()', message: 'First', statusCode: 401)]
    #[Security("is_granted('READ')", message: 'Second', statusCode: 404)]
    public function twoSecurities(): string
    {
        return 'secret';
    }

    #[Query]
    #[Logged]
    #[Security(rule: [AccessRules::class, 'canRead'], message: 'Rule')]
    #[Security("is_granted('NEVER')", message: 'Expression', statusCode: 404)]
    public function loggedRuleExpression(): string
    {
        return 'secret';
    }

    #[Query]
    #[Security('is_logged()')]
    #[Security(rule: [AccessRules::class, 'canRead'], failWith: null)]
    public function secondOwnNull(): string
    {
        return 'secret';
    }

    #[Query]
    #[Security("user != null and user.name == 'Kate' and this.accepts(variables) and is_owner(variables)")]
    #[Security("authenticationService.isLogged() and authorizationService.isAllowed('READ')")]
    public function variables(string $variables = 'secret'): string
    {
        return 'secret';
    }

    #[Query]
    #[Security(rule: [AccessRules::class, 'knowsTheContext'])]
    public function ruleContext(string $ruleContext = 'secret'): string
    {
        return 'secret';
    }

    #[Query]
    #[Security("user != null and user.name == 'Kate'")]
    public function user(string $user = 'secret'): string
    {
        return 'secret';
    }

    #[Query]
    #[Security('user')]
    public function nonBooleanExpression(): string
    {
        return 'secret';
    }

    #[Query]
    #[Security(rule: [AccessRules::class, 'returnsNoBoolean'])]
    public function nonBooleanRule(): string
    {
        return 'secret';
    }

    #[Query]
    #[Right('READ')]
    #[Right('COMMENT')]
    public function twoRights(): string
    {
        return 'secret';
    }

    #[Query]
    #[Right('READ')]
    #[Right('NEVER')]
    public function missingSecondRight(): string
    {
        return 'secret';
    }
}
