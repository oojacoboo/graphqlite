<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Cache;

use ArrayIterator;
use Closure;
use DateInterval;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use Psr\SimpleCache\InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Cache\PrefixedCache;

use function array_keys;
use function str_split;

class PrefixedCacheTest extends TestCase
{
    /** @param Closure(CacheInterface): mixed $call */
    #[DataProvider('calls')]
    public function testAnErrorOfTheCacheReachesTheCaller(string $method, Closure $call): void
    {
        $exception = new RuntimeException('The cache is down');
        $cache = $this->createStub(CacheInterface::class);
        $cache->method($method)->willThrowException($exception);

        $this->expectExceptionObject($exception);

        $call(new PrefixedCache($cache, 'prefix'));
    }

    /** @return iterable<string, array{string, Closure(CacheInterface): mixed}> */
    public static function calls(): iterable
    {
        yield 'get' => ['get', static fn (CacheInterface $cache) => $cache->get('key')];
        yield 'set' => ['set', static fn (CacheInterface $cache) => $cache->set('key', 'value')];
        yield 'delete' => ['delete', static fn (CacheInterface $cache) => $cache->delete('key')];
        yield 'clear' => ['clear', static fn (CacheInterface $cache) => $cache->clear()];
        yield 'getMultiple' => ['getMultiple', static fn (CacheInterface $cache) => $cache->getMultiple(['key'])];
        yield 'setMultiple' => ['setMultiple', static fn (CacheInterface $cache) => $cache->setMultiple(['key' => 'value'])];
        yield 'deleteMultiple' => ['deleteMultiple', static fn (CacheInterface $cache) => $cache->deleteMultiple(['key'])];
        yield 'has' => ['has', static fn (CacheInterface $cache) => $cache->has('key')];
    }

    public function testAnErrorWhileTheValuesAreReadReachesTheCaller(): void
    {
        $exception = new RuntimeException('The cache is down');
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('getMultiple')->willReturnCallback(static function () use ($exception): Generator {
            yield 'prefix_first' => 1;

            throw $exception;
        });

        $this->expectExceptionObject($exception);

        (new PrefixedCache($cache, 'prefix'))->getMultiple(['first', 'second']);
    }

    public function testAFailureWithoutAnErrorIsReported(): void
    {
        $cache = $this->createStub(CacheInterface::class);
        foreach (['set', 'delete', 'clear', 'setMultiple', 'deleteMultiple'] as $method) {
            $cache->method($method)->willReturn(false);
        }
        $prefixed = new PrefixedCache($cache, 'prefix');

        $this->assertFalse($prefixed->set('key', 'value'));
        $this->assertFalse($prefixed->delete('key'));
        $this->assertFalse($prefixed->clear());
        $this->assertFalse($prefixed->setMultiple(['key' => 'value']));
        $this->assertFalse($prefixed->deleteMultiple(['key']));
    }

    /** @param Closure(CacheInterface, mixed): mixed $call */
    #[DataProvider('callsWithAKey')]
    public function testRefusesAKey(Closure $call): void
    {
        $adapter = new ArrayAdapter();
        $cache = new PrefixedCache(new Psr16Cache($adapter), 'prefix');
        $messages = ['' => 'Cache key length must be greater than zero.'];
        foreach (str_split('{}()/\@:') as $character) {
            $messages['App' . $character . 'Product'] = 'Cache key "App' . $character . 'Product" contains reserved characters "{}()/\@:".';
        }

        foreach ($messages as $key => $message) {
            try {
                $call($cache, $key);
                $this->fail('The key "' . $key . '" was accepted');
            } catch (InvalidArgumentException $exception) {
                $this->assertSame($message, $exception->getMessage());
            }
        }

        $this->assertSame([], $adapter->getValues());
    }

    /** @return iterable<string, array{Closure(CacheInterface, mixed): mixed}> */
    public static function callsWithAKey(): iterable
    {
        yield from self::callsWithAKeyAsValue();
        yield 'setMultiple' => [static fn (CacheInterface $cache, mixed $key) => $cache->setMultiple(['app.products' => 1, $key => 2])];
        yield 'setMultiple, iterator' => [static fn (CacheInterface $cache, mixed $key) => $cache->setMultiple(new ArrayIterator(['app.products' => 1, $key => 2]))];
    }

    /** @return iterable<string, array{Closure(CacheInterface, mixed): mixed}> */
    public static function callsWithAKeyAsValue(): iterable
    {
        yield 'get' => [static fn (CacheInterface $cache, mixed $key) => $cache->get($key)];
        yield 'set' => [static fn (CacheInterface $cache, mixed $key) => $cache->set($key, 1)];
        yield 'delete' => [static fn (CacheInterface $cache, mixed $key) => $cache->delete($key)];
        yield 'has' => [static fn (CacheInterface $cache, mixed $key) => $cache->has($key)];
        yield 'getMultiple' => [static fn (CacheInterface $cache, mixed $key) => $cache->getMultiple(['app.products', $key])];
        yield 'deleteMultiple' => [static fn (CacheInterface $cache, mixed $key) => $cache->deleteMultiple(['app.products', $key])];
    }

    /** @param Closure(CacheInterface, mixed): mixed $call */
    #[DataProvider('callsWithAKeyAsValue')]
    public function testRefusesAKeyThatIsNoString(Closure $call): void
    {
        $cache = new PrefixedCache(new Psr16Cache(new ArrayAdapter()), 'prefix');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cache key must be string, "int" given.');

        $call($cache, 12);
    }

    #[TestWith(['getMultiple'])]
    #[TestWith(['deleteMultiple'])]
    public function testRefusesKeysThatAreNoList(string $method): void
    {
        $cache = new PrefixedCache(new Psr16Cache(new ArrayAdapter()), 'prefix');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cache keys must be array or Traversable, "string" given.');

        $cache->$method('app.products');
    }

    /** PHP turns such a key of an array into an integer */
    public function testAcceptsAKeyOfDigits(): void
    {
        $adapter = new ArrayAdapter();
        $cache = new PrefixedCache(new Psr16Cache($adapter), 'prefix');

        $this->assertTrue($cache->setMultiple(['12' => 'twelve', 'app.products' => 'lamp']));

        $this->assertSame(['prefix_12', 'prefix_app.products'], array_keys($adapter->getValues()));
        $this->assertSame('twelve', $cache->get('12'));
        $pairs = [];
        foreach ($cache->getMultiple(['app.products', '12']) as $key => $value) {
            $pairs[] = [$key, $value];
        }
        $this->assertSame([['app.products', 'lamp'], ['12', 'twelve']], $pairs);
    }

    public function testGivesBackTheValuesByTheKeysAskedFor(): void
    {
        $cache = new PrefixedCache(new Psr16Cache(new ArrayAdapter()), 'prefix');
        $cache->setMultiple((static function (): Generator {
            yield 'first' => false;
            yield 'second' => null;
        })());

        foreach ([['missing', 'second', 'first'], new ArrayIterator(['a' => 'missing', 'b' => 'second', 'c' => 'first'])] as $keys) {
            $this->assertSame(['missing' => 'default', 'second' => null, 'first' => false], $cache->getMultiple($keys, 'default'));
        }

        $this->assertNull($cache->get('second', 'default'));
        $this->assertSame('default', $cache->get('missing', 'default'));
        $this->assertNull($cache->get('missing'));
        $this->assertTrue($cache->has('second'));
        $this->assertFalse($cache->has('missing'));
    }

    public function testAMissingKeyThatTheCacheLeavesOutHasTheDefault(): void
    {
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('getMultiple')->willReturn(['prefix_first' => 1]);

        $this->assertSame(['first' => 1, 'second' => 'default'], (new PrefixedCache($cache, 'prefix'))->getMultiple(['first', 'second'], 'default'));
    }

    #[TestWith([null])]
    #[TestWith([60])]
    #[TestWith([0])]
    #[TestWith([new DateInterval('PT1H')])]
    public function testPassesTheTimeToLive(int|DateInterval|null $ttl): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects($this->once())->method('set')->with('prefix_key', 'value', $ttl)->willReturn(true);
        $cache->expects($this->once())->method('setMultiple')->with(['prefix_key' => 'value'], $ttl)->willReturn(true);
        $prefixed = new PrefixedCache($cache, 'prefix');

        $this->assertTrue($prefixed->set('key', 'value', $ttl));
        $this->assertTrue($prefixed->setMultiple(['key' => 'value'], $ttl));
    }

    public function testTwoPrefixesShareACache(): void
    {
        $adapter = new ArrayAdapter();
        $first = new PrefixedCache(new Psr16Cache($adapter), 'first');
        $second = new PrefixedCache(new Psr16Cache($adapter), 'second');
        $first->set('key', 'of the first');

        $this->assertNull($second->get('key'));
        $this->assertFalse($second->has('key'));
        $this->assertSame(['key' => null], $second->getMultiple(['key']));

        $second->set('key', 'of the second');
        $second->delete('key');
        $second->deleteMultiple(['key']);

        $this->assertSame('of the first', $first->get('key'));
        $this->assertSame(['first_key'], array_keys($adapter->getValues()));
    }

    public function testClearEmptiesTheWholeCache(): void
    {
        $cache = new Psr16Cache(new ArrayAdapter());
        $cache->set('of.the.application', 'value');
        $prefixed = new PrefixedCache($cache, 'prefix');
        $prefixed->set('key', 'value');

        $this->assertTrue($prefixed->clear());

        $this->assertFalse($prefixed->has('key'));
        $this->assertFalse($cache->has('of.the.application'));
    }
}
