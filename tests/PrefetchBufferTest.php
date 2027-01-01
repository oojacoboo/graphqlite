<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use Exception;
use PHPUnit\Framework\TestCase;
use stdClass;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;
use TheCodingMachine\GraphQLite\PrefetchBuffer;

class PrefetchBufferTest extends TestCase
{
    public function testSourcesShareABatchPerArguments(): void
    {
        $buffer = new PrefetchBuffer();
        [$first, $second, $third] = [new stdClass(), new stdClass(), new stdClass()];

        $batch = $buffer->register($first, ['int' => 42]);
        $otherBatch = $buffer->register($second, ['int' => 24]);

        $this->assertNotSame($batch, $otherBatch);
        $this->assertSame($batch, $buffer->register($third, ['int' => 42]));
        $this->assertSame($batch, $buffer->register($first, ['int' => 42]));
        $this->assertSame([$first, $third], $batch->resolve(static fn (array $sources): array => $sources));
        $this->assertSame([$second], $otherBatch->resolve(static fn (array $sources): array => $sources));
    }

    public function testABatchClosesWhenItResolves(): void
    {
        $buffer = new PrefetchBuffer();
        [$first, $second] = [new stdClass(), new stdClass()];

        $batch = $buffer->register($first, []);
        $laterBatch = $batch->resolve(static fn () => $buffer->register($second, []));

        $this->assertNotSame($batch, $laterBatch);
        $this->assertSame($batch, $buffer->register($first, []));
        $this->assertSame([$second], $laterBatch->resolve(static fn (array $sources): array => $sources));
    }

    public function testABatchResolvesOnce(): void
    {
        $batch = (new PrefetchBuffer())->register(new stdClass(), []);

        $this->assertNull($batch->resolve(static fn () => null));
        $this->assertNull($batch->resolve(fn () => $this->fail('Called again')));
    }

    public function testABatchFailsOnce(): void
    {
        $batch = (new PrefetchBuffer())->register(new stdClass(), []);
        $exception = new Exception('No prefetch');

        $thrown = [];
        foreach ([static fn () => throw $exception, fn () => $this->fail('Called again')] as $prefetch) {
            try {
                $batch->resolve($prefetch);
            } catch (Exception $e) {
                $thrown[] = $e;
            }
        }

        $this->assertSame([$exception, $exception], $thrown);
    }

    public function testABatchThatIsAskedForItsResultWhileItRunsFails(): void
    {
        $batch = (new PrefetchBuffer())->register(new stdClass(), []);
        $failure = null;

        $result = $batch->resolve(function () use ($batch, &$failure): string {
            try {
                $batch->resolve(fn () => $this->fail('Called again'));
            } catch (GraphQLRuntimeException $e) {
                $failure = $e;
            }

            return 'result';
        });

        $this->assertInstanceOf(GraphQLRuntimeException::class, $failure);
        $this->assertSame('result', $result);
        $this->assertSame('result', $batch->resolve(fn () => $this->fail('Called again')));
    }
}
