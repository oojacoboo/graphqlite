<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\Query;

class PosterController
{
    #[Query]
    public function poster(): Poster
    {
        return new Poster();
    }

    #[Query]
    public function signedPoster(): SignedPoster
    {
        return new SignedPoster();
    }

    #[Query]
    public function savePoster(PosterData $data): string
    {
        return $data->price;
    }
}
