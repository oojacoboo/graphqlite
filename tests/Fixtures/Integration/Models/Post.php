<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models;

use DateTimeInterface;
use TheCodingMachine\GraphQLite\Annotations\Cost;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
#[Input(name: 'PostInput', default: true)]
class Post
{
    #[Field(for: 'Post')]
    public int $id = 1;

    #[Field]
    public string $title;

    #[Field(for: ['Post', 'PostInput'])]
    public DateTimeInterface $publishedAt;

    #[Field(name: 'comment')]
    #[Cost(complexity: 5)]
    private string|null $description = 'foo';

    #[Field]
    public string|null $summary = 'foo';

    #[Field]
    #[Cost(complexity: 3)]
    public Contact|null $author = null;

    public int $views = 0;

    public function __construct(string $title, $dummy = null)
    {
        $this->title = $title;
        $this->description = 'bar';
    }

    public function getDescription(): string|null
    {
        return $this->description;
    }

    public function setDescription(string|null $description): void
    {
        $this->description = $description;
    }

    public function setSummary(string|null $summary): void
    {
        $this->summary = $summary;
    }
}
