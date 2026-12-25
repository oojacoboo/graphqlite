<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access\Hidden;

use TheCodingMachine\GraphQLite\Annotations;
use TheCodingMachine\GraphQLite\Attributes\HideIfUnauthorized;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\Security;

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
    #[Annotations\HideIfUnauthorized]
    public function oldName(): string
    {
        return 'secret';
    }

    #[Query]
    public function sourceField(): SourceFieldType
    {
        return new SourceFieldType();
    }

    #[Query]
    public function write(HiddenInput $input): string
    {
        return $input->secret;
    }
}
