<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeNames\Models;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Security;
use TheCodingMachine\GraphQLite\Undefined;

/** A partial update: what is Undefined was not sent. */
#[Input]
class UpdateBookInput
{
    private string $title;

    #[Field]
    public Genre|Undefined $genre = Undefined::VALUE;

    #[Field]
    #[Security("is_granted('EDIT_NOTE')")]
    public string|Undefined $note = Undefined::VALUE;

    #[Field]
    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getTitle(): string
    {
        return $this->title;
    }
}
