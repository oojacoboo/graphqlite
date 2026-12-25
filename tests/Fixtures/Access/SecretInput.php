<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access;

use TheCodingMachine\GraphQLite\Annotations\FailWith;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\Annotations\Security;

#[Input]
class SecretInput
{
    public string $secret = 'nothing written';

    public function accepts(string $value): bool
    {
        return $value === 'secret';
    }

    #[Field]
    #[FailWith(null)]
    public function setOpen(string|null $open): void
    {
        $this->secret = $open;
    }

    #[Field]
    #[Logged]
    public function setLogged(string|null $logged): void
    {
        $this->secret = $logged;
    }

    #[Field]
    #[Right('READ')]
    public function setRight(string|null $right): void
    {
        $this->secret = $right;
    }

    #[Field]
    #[Security("is_granted('READ')")]
    public function setExpression(string|null $expression): void
    {
        $this->secret = $expression;
    }

    #[Field]
    #[Security(rule: [AccessRules::class, 'canRead'])]
    public function setRule(string|null $rule): void
    {
        $this->secret = $rule;
    }

    #[Field]
    #[Security(rule: new RuleWithMessage())]
    public function setRuleWithMessage(string|null $ruleWithMessage): void
    {
        $this->secret = $ruleWithMessage;
    }

    #[Field]
    #[Logged]
    #[Right('READ')]
    public function setLoggedRight(string|null $loggedRight): void
    {
        $this->secret = $loggedRight;
    }

    #[Field]
    #[Logged]
    #[Security("is_granted('READ')")]
    public function setLoggedExpression(string|null $loggedExpression): void
    {
        $this->secret = $loggedExpression;
    }

    #[Field]
    #[Right('READ')]
    #[Security(rule: [AccessRules::class, 'canRead'])]
    public function setRightRule(string|null $rightRule): void
    {
        $this->secret = $rightRule;
    }

    #[Field]
    #[Security("is_granted('READ')")]
    #[Right('READ')]
    #[Logged]
    public function setAllThree(string|null $allThree): void
    {
        $this->secret = $allThree;
    }

    #[Field]
    #[Logged]
    #[FailWith('nothing')]
    public function setLoggedFailWith(string|null $loggedFailWith): void
    {
        $this->secret = $loggedFailWith;
    }

    #[Field]
    #[Logged]
    #[FailWith(null)]
    public function setLoggedFailWithNull(string|null $loggedFailWithNull): void
    {
        $this->secret = $loggedFailWithNull;
    }

    #[Field]
    #[Right('READ')]
    #[FailWith(null)]
    public function setRightFailWithNull(string|null $rightFailWithNull): void
    {
        $this->secret = $rightFailWithNull;
    }

    #[Field]
    #[Logged]
    #[Right('READ')]
    #[FailWith(null)]
    public function setLoggedRightFailWithNull(string|null $loggedRightFailWithNull): void
    {
        $this->secret = $loggedRightFailWithNull;
    }

    #[Field]
    #[Security("is_granted('READ')")]
    #[FailWith(null)]
    public function setExpressionFailWithNull(string|null $expressionFailWithNull): void
    {
        $this->secret = $expressionFailWithNull;
    }

    #[Field]
    #[Security(rule: [AccessRules::class, 'canRead'])]
    #[FailWith('nothing')]
    public function setRuleFailWith(string|null $ruleFailWith): void
    {
        $this->secret = $ruleFailWith;
    }

    #[Field]
    #[Security("is_granted('READ')", failWith: null)]
    public function setOwnNull(string|null $ownNull): void
    {
        $this->secret = $ownNull;
    }

    #[Field]
    #[Security("is_granted('READ')", failWith: 'own')]
    #[FailWith('nothing')]
    public function setOwnValueBesideFailWith(string|null $ownValueBesideFailWith): void
    {
        $this->secret = $ownValueBesideFailWith;
    }

    #[Field]
    #[Logged]
    #[Security("is_granted('READ')", failWith: null)]
    public function setLoggedOwnNull(string|null $loggedOwnNull): void
    {
        $this->secret = $loggedOwnNull;
    }

    #[Field]
    #[Right('READ')]
    #[Security('is_logged()', failWith: null)]
    public function setRightOwnNull(string|null $rightOwnNull): void
    {
        $this->secret = $rightOwnNull;
    }

    #[Field]
    #[Logged]
    #[Security("is_granted('READ')", failWith: null)]
    #[FailWith('nothing')]
    public function setLoggedOwnNullBesideFailWith(string|null $loggedOwnNullBesideFailWith): void
    {
        $this->secret = $loggedOwnNullBesideFailWith;
    }

    #[Field]
    #[Security('is_logged()', message: 'First', statusCode: 401)]
    #[Security("is_granted('READ')", message: 'Second', statusCode: 404)]
    public function setTwoSecurities(string|null $twoSecurities): void
    {
        $this->secret = $twoSecurities;
    }

    #[Field]
    #[Logged]
    #[Security(rule: [AccessRules::class, 'canRead'], message: 'Rule')]
    #[Security("is_granted('NEVER')", message: 'Expression', statusCode: 404)]
    public function setLoggedRuleExpression(string|null $loggedRuleExpression): void
    {
        $this->secret = $loggedRuleExpression;
    }

    #[Field]
    #[Security('is_logged()')]
    #[Security(rule: [AccessRules::class, 'canRead'], failWith: null)]
    public function setSecondOwnNull(string|null $secondOwnNull): void
    {
        $this->secret = $secondOwnNull;
    }

    #[Field]
    #[Security("user != null and user.name == 'Kate' and this.accepts(variables) and is_owner(variables)")]
    #[Security("authenticationService.isLogged() and authorizationService.isAllowed('READ')")]
    public function setVariables(string|null $variables): void
    {
        $this->secret = $variables;
    }

    #[Field]
    #[Security(rule: [AccessRules::class, 'knowsTheContext'])]
    public function setRuleContext(string|null $ruleContext): void
    {
        $this->secret = $ruleContext;
    }

    #[Field]
    #[Security("user != null and user.name == 'Kate'")]
    public function setUser(string|null $user): void
    {
        $this->secret = $user;
    }

    #[Field]
    #[Security('user')]
    public function setNonBooleanExpression(string|null $nonBooleanExpression): void
    {
        $this->secret = $nonBooleanExpression;
    }

    #[Field]
    #[Security(rule: [AccessRules::class, 'returnsNoBoolean'])]
    public function setNonBooleanRule(string|null $nonBooleanRule): void
    {
        $this->secret = $nonBooleanRule;
    }

    #[Field]
    #[Right('READ')]
    #[Right('COMMENT')]
    public function setTwoRights(string|null $twoRights): void
    {
        $this->secret = $twoRights;
    }

    #[Field]
    #[Right('READ')]
    #[Right('NEVER')]
    public function setMissingSecondRight(string|null $missingSecondRight): void
    {
        $this->secret = $missingSecondRight;
    }
}
