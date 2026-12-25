<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access\Hidden;

use TheCodingMachine\GraphQLite\Annotations\HideIfUnauthorized;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Annotations\Security;
use TheCodingMachine\GraphQLite\Attributes;

/** Every place where #[HideIfUnauthorized] can stand. */
class HiddenController
{
    #[Query]
    public function open(): string
    {
        return 'open';
    }

    #[Query]
    #[Logged]
    #[HideIfUnauthorized]
    public function logged(): string
    {
        return 'secret';
    }

    #[Query]
    #[Security('is_logged()')]
    #[HideIfUnauthorized]
    public function security(): string
    {
        return 'secret';
    }

    #[Query]
    #[HideIfUnauthorized]
    public function alone(): string
    {
        return 'secret';
    }

    #[Query]
    #[Attributes\HideIfUnauthorized]
    public function newName(): string
    {
        return 'secret';
    }

    #[Query]
    public function sourceField(): SourceFieldType
    {
        return new SourceFieldType();
    }

    #[Query]
    public function oldSourceField(): OldSourceFieldType
    {
        return new OldSourceFieldType();
    }

    #[Query]
    public function write(HiddenInput $input): string
    {
        return $input->secret;
    }
}
