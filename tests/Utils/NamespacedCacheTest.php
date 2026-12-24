<?php

namespace TheCodingMachine\GraphQLite\Tests\Utils;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;
use TheCodingMachine\GraphQLite\Utils\NamespacedCache;

use function substr;

class NamespacedCacheTest extends TestCase
{
    use CollectsDeprecations;

    public function testCache(): void
    {
        $cache = new NamespacedCache(new Psr16Cache(new ArrayAdapter()));

        $cache->set('foo', 'bar');
        $this->assertSame('bar', $cache->get('foo'));
        $cache->delete('foo');
        $this->assertSame('baz', $cache->get('foo', 'baz'));

        $cache->setMultiple(['foo' => 'bar']);
        $this->assertSame(['foo' => 'bar'], $cache->getMultiple(['foo']));
        $this->assertTrue($cache->has('foo'));
        $cache->deleteMultiple(['foo']);
        $this->assertFalse($cache->has('foo'));

        $cache->set('foo', 'bar');
        $cache->clear();
        $this->assertFalse($cache->has('foo'));
    }

    public function testOnlyTheFirstKeyWithReservedCharactersIsReported(): void
    {
        $stored = [];
        // Most backends refuse such a key, and some accept it
        $backend = $this->createStub(CacheInterface::class);
        $backend->method('set')->willReturnCallback(static function (string $key, mixed $value) use (&$stored): bool {
            $stored[substr($key, 8)] = $value;

            return true;
        });
        $cache = new NamespacedCache($backend);

        $this->assertSame(
            ['Cache key "App\Type:1" contains one of {}()/\@: which PSR-16 reserves. GraphQLite 9 refuses it. Replace them.'],
            $this->collectDeprecations(static function () use ($cache): void {
                $cache->set('App.Type.1', 'one');
                $cache->set('App\Type:1', 'two');
                $cache->set('App\Type:2', 'three');
                $cache->get('App\Type:1');
            }),
        );
        $this->assertSame(['App.Type.1' => 'one', 'App\Type:1' => 'two', 'App\Type:2' => 'three'], $stored);
    }

    #[TestWith(['get', ['a/b']])]
    #[TestWith(['set', ['a/b', 1]])]
    #[TestWith(['delete', ['a/b']])]
    #[TestWith(['has', ['a/b']])]
    #[TestWith(['getMultiple', [['a/b']]])]
    #[TestWith(['setMultiple', [['a/b' => 1]]])]
    #[TestWith(['deleteMultiple', [['a/b']]])]
    public function testEveryMethodLooksAtItsKeys(string $method, array $arguments): void
    {
        // PSR-16 1.0 declares no return types, so a stub would answer null
        $backend = $this->createStub(CacheInterface::class);
        foreach (['set', 'delete', 'has', 'setMultiple', 'deleteMultiple'] as $answersBool) {
            $backend->method($answersBool)->willReturn(true);
        }
        $cache = new NamespacedCache($backend);

        $this->assertSame(
            ['Cache key "a/b" contains one of {}()/\@: which PSR-16 reserves. GraphQLite 9 refuses it. Replace them.'],
            $this->collectDeprecations(static fn () => $cache->$method(...$arguments)),
        );
    }

    public function testKeysThatMeanTheSameInVersion9(): void
    {
        $this->assertSame([], $this->collectDeprecations(function (): void {
            $cache = new NamespacedCache(new Psr16Cache(new ArrayAdapter()));

            // PHP turns the key "123" of an array into an integer
            $cache->setMultiple(['123' => 'number', 'App.Type_1-a' => 'text']);
            $this->assertSame('number', $cache->get('123'));
            $this->assertSame('text', $cache->get('App.Type_1-a'));
        }));
    }
}
