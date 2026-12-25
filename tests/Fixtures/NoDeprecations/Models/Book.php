<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Models;

use Closure;
use TheCodingMachine\GraphQLite\Annotations\Cost;
use TheCodingMachine\GraphQLite\Annotations\FailWith;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\Annotations\Security;
use TheCodingMachine\GraphQLite\Annotations\Type;
use TheCodingMachine\GraphQLite\Directives\BuiltIn\Deprecated;
use TheCodingMachine\GraphQLite\Security\SecurityRuleContext;

#[Type]
class Book implements Publication
{
    #[Field]
    public Genre $genre = Genre::Fiction;

    public function __construct(private readonly string $title)
    {
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    /** @return Closure(): Author */
    #[Field]
    public function getAuthor(): Closure
    {
        return static fn (): Author => new Author('Aurore Dupin');
    }

    #[Field]
    #[Security(rule: [self::class, 'isPublished'], message: 'Not published yet')]
    #[Cost(complexity: 2)]
    public function getText(): string
    {
        return 'Text of ' . $this->title;
    }

    #[Field]
    #[Security("this.getTitle() == 'Indiana'", failWith: null)]
    public function getSummary(): string|null
    {
        return 'Summary of ' . $this->title;
    }

    #[Field]
    #[Logged]
    #[Right('SEE_SALES')]
    #[FailWith(null)]
    public function getSales(): int|null
    {
        return 100;
    }

    #[Field]
    #[Deprecated(reason: 'Use title')]
    public function getName(): string
    {
        return $this->title;
    }

    public static function isPublished(SecurityRuleContext $context): bool
    {
        return $context->source->getTitle() !== '';
    }
}
