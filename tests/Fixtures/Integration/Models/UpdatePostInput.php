<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models;

use DateTimeInterface;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Undefined;

/** A partial update: what is Undefined was not sent. */
#[Input]
class UpdatePostInput
{
    #[Field]
    public string|Undefined $title = Undefined::VALUE;

    #[Field]
    public DateTimeInterface|Undefined $publishedAt = Undefined::VALUE;

    #[Field]
    public string|Undefined|null $comment = Undefined::VALUE;

    #[Field]
    public string|Undefined|null $summary = Undefined::VALUE;

    #[Field]
    public Contact|Undefined|null $author = Undefined::VALUE;

    #[Field]
    public int|Undefined $views = Undefined::VALUE;

    #[Field]
    private string|Undefined|null $inaccessible = Undefined::VALUE;

    private function setInaccessible(string $inaccessible): void
    {
        $this->inaccessible = $inaccessible;
    }
}
