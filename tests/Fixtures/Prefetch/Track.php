<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Prefetch;

use RuntimeException;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Prefetch;
use TheCodingMachine\GraphQLite\Annotations\Type;

use function array_fill_keys;
use function array_map;
use function count;

/** Records the titles each call of a prefetch method receives */
#[Type]
final class Track
{
    /** @var list<list<string>> */
    public static array $calls = [];

    /** @var list<Track> */
    public array $similar = [];

    public function __construct(
        #[Field]
        public readonly string $title,
    )
    {
    }

    /**
     * Waits for a prefetch method, so its tracks come up after the fields of the level above are resolved
     *
     * @return list<Track>
     */
    #[Field]
    public function similar(#[Prefetch('waitForLevel')] bool $waited): array
    {
        return $this->similar;
    }

    /** @param array<string, int> $plays */
    #[Field]
    public function plays(#[Prefetch('countPlays')] array $plays): int
    {
        return $plays[$this->title];
    }

    #[Field]
    public function lyrics(#[Prefetch('findLyrics')] string|null $lyrics): string|null
    {
        return $lyrics;
    }

    #[Field]
    public function rating(#[Prefetch('rate')] int $rating): int|null
    {
        return $rating;
    }

    /**
     * @param list<self> $tracks
     *
     * @return array<string, int> The number of tracks in the call, by title
     */
    public static function countPlays(array $tracks, int $factor = 1): array
    {
        return array_fill_keys(self::record($tracks), count($tracks) * $factor);
    }

    /** @param list<self> $tracks */
    public static function waitForLevel(array $tracks): bool
    {
        return true;
    }

    /** @param list<self> $tracks */
    public static function findLyrics(array $tracks): string|null
    {
        self::record($tracks);

        return null;
    }

    /** @param list<self> $tracks */
    public static function rate(array $tracks): int
    {
        self::record($tracks);

        throw new RuntimeException('No ratings');
    }

    /**
     * @param list<self> $tracks
     *
     * @return list<string>
     */
    private static function record(array $tracks): array
    {
        return self::$calls[] = array_map(static fn (self $track): string => $track->title, $tracks);
    }
}
