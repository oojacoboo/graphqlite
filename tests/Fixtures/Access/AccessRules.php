<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access;

use TheCodingMachine\GraphQLite\Security\SecurityRuleContext;

final class AccessRules
{
    public static function canRead(SecurityRuleContext $context): bool
    {
        return $context->isGranted('READ');
    }

    /** Reads everything a rule is given. */
    public static function knowsTheContext(SecurityRuleContext $context): bool
    {
        return $context->user?->name === 'Kate'
            && $context->source?->accepts($context->argument('ruleContext')) === true
            && $context->isLogged()
            && $context->isGranted('READ');
    }

    public static function returnsNoBoolean(): string
    {
        return 'false';
    }
}
