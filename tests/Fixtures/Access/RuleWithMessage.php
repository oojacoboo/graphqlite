<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access;

use TheCodingMachine\GraphQLite\Security\SecurityRuleContextInterface;
use TheCodingMachine\GraphQLite\Security\SecurityRuleMessageInterface;

final class RuleWithMessage implements SecurityRuleMessageInterface
{
    public function __invoke(SecurityRuleContextInterface $context): bool
    {
        return $context->isGranted('READ');
    }

    public function getRefusalMessage(): string
    {
        return 'Readers only.';
    }
}
