<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

#[ExtendType(name: 'Contact')]
class MailExtension extends SharedExtension
{
    #[Field]
    public function mail(Contact $contact): string
    {
        return 'mail';
    }
}
