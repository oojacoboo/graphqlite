<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplaced;

use TheCodingMachine\GraphQLite\Attributes\Query;

class AnimalController
{
    #[Query]
    public function living(): Living
    {
        return new Living();
    }

    #[Query]
    public function dog(bool $puppy = false): Dog
    {
        return $puppy ? new Puppy() : new Dog();
    }

    /** @return Dog[] */
    #[Query]
    public function dogs(): array
    {
        return [new Puppy()];
    }

    #[Query]
    public function puppy(): Puppy
    {
        return new Puppy();
    }

    #[Query]
    public function newborn(): Newborn
    {
        return new Newborn();
    }

    #[Query(outputType: 'ShownPuppy!')]
    public function shownPuppy(): ShownPuppy
    {
        return new ShownPuppy();
    }
}
