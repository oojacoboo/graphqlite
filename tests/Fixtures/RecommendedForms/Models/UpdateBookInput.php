<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Security;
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
