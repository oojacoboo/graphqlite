<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ResolverArguments;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Security;
use TheCodingMachine\GraphQLite\Security\SecurityRuleContextInterface;

use function substr;

#[ExtendType(class: Book::class)]
final class BookExtension
{
    public static SecurityRuleContextInterface|null $ruleContext = null;

    #[Field]
    #[Security(rule: [self::class, 'recordContext'])]
    public function excerpt(Book $book, int $offset, int $length): string
    {
        return substr($book->title, $offset, $length);
    }

    public static function recordContext(SecurityRuleContextInterface $context): bool
    {
        self::$ruleContext = $context;

        return true;
    }
}
