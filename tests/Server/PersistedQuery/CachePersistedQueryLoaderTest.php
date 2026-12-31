<?php

namespace TheCodingMachine\GraphQLite\Tests\Server\PersistedQuery;

use GraphQL\Server\OperationParams;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Server\PersistedQuery\CachePersistedQueryLoader;
use TheCodingMachine\GraphQLite\Server\PersistedQuery\PersistedQueryIdInvalidException;
use TheCodingMachine\GraphQLite\Server\PersistedQuery\PersistedQueryNotFoundException;

class CachePersistedQueryLoaderTest extends TestCase
{
    private const QUERY_STRING = 'query { field }';
    private const QUERY_HASH = '7b82cd908482825da2a4381cdda62a1384faa0c1b4c248e086aa44aa59fb9cd8';

    private Psr16Cache $cache;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cache = new Psr16Cache(new ArrayAdapter());
    }

    public function testReturnsQueryFromCache(): void
    {
        $loader = new CachePersistedQueryLoader($this->cache);

        $this->cache->set(self::QUERY_HASH, self::QUERY_STRING);

        self::assertSame(self::QUERY_STRING, $loader(self::QUERY_HASH, OperationParams::create([])));
        self::assertSame(self::QUERY_STRING, $loader(strtoupper(self::QUERY_HASH), OperationParams::create([])));
    }

    public function testSavesQueryIntoCache(): void
    {
        $loader = new CachePersistedQueryLoader($this->cache);

        self::assertSame(self::QUERY_STRING, $loader(self::QUERY_HASH, OperationParams::create([
            'query' => self::QUERY_STRING,
        ])));
        self::assertTrue($this->cache->has(self::QUERY_HASH));
        self::assertSame(self::QUERY_STRING, $this->cache->get(self::QUERY_HASH));
    }

    #[TestWith(['book_7'])]
    #[TestWith(['7b82cd908482825da2a4381cdda62a1384faa0c1b4c248e086aa44aa59fb9c'])]
    #[TestWith(['7b82cd908482825da2a4381cdda62a1384faa0c1b4c248e086aa44aa59fb9cd8' . "\n"])]
    #[TestWith(['zb82cd908482825da2a4381cdda62a1384faa0c1b4c248e086aa44aa59fb9cd8'])]
    public function testAnIdThatIsNotASha256HashDoesNotReadTheCache(string $queryId): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects(self::never())->method(self::anything());

        $this->expectException(PersistedQueryNotFoundException::class);

        (new CachePersistedQueryLoader($cache))($queryId, OperationParams::create([]));
    }

    #[TestWith(['a value of the application'])]
    #[TestWith([['title' => 'a value of the application']])]
    #[TestWith([7])]
    public function testACachedValueThatDoesNotMatchTheIdIsNotAQuery(mixed $value): void
    {
        $loader = new CachePersistedQueryLoader($this->cache);
        $this->cache->set(self::QUERY_HASH, $value);

        try {
            $loader(self::QUERY_HASH, OperationParams::create([]));
            self::fail('The cached value is not the query of that ID');
        } catch (PersistedQueryNotFoundException $e) {
            self::assertStringNotContainsString('a value of the application', $e->getMessage());
        }

        self::assertSame(self::QUERY_STRING, $loader(self::QUERY_HASH, OperationParams::create(['query' => self::QUERY_STRING])));
        self::assertSame(self::QUERY_STRING, $loader(self::QUERY_HASH, OperationParams::create([])));
    }

    public function testThrowsNotFoundExceptionWhenQueryNotFound(): void
    {
        $this->expectException(PersistedQueryNotFoundException::class);
        $this->expectExceptionMessage('Persisted query by that ID was not found and "query" was omitted.');

        $loader = new CachePersistedQueryLoader($this->cache);

        $loader('asd', OperationParams::create([]));
    }

    public function testThrowsIdInvalidExceptionWhenQueryDoesNotMatchId(): void
    {
        $this->expectException(PersistedQueryIdInvalidException::class);
        $this->expectExceptionMessage('Persisted query by that ID doesnt match the provided query; you are likely incorrectly hashing your query.');

        $loader = new CachePersistedQueryLoader($this->cache);

        $loader('asd', OperationParams::create([
            'query' => self::QUERY_STRING
        ]));
    }
}