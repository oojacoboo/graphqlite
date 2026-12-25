<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Containers;

use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\LazyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\NotFoundException;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestType;

final class LazyContainerTest extends TestCase
{
    private function getContainer(): LazyContainer
    {
        return new LazyContainer(entries: [
            'foo' => static fn () => 'bar',
        ]);
    }

    public function testFromContainer(): void
    {
        $container = new BasicAutoWiringContainer($this->getContainer());

        $this->assertTrue($container->has('foo'));
        $this->assertFalse($container->has('bar'));

        $this->assertSame('bar', $container->get('foo'));
    }

    public function testInstantiate(): void
    {
        $container = new BasicAutoWiringContainer($this->getContainer());

        $this->assertTrue($container->has(TestType::class));
        $type = $container->get(TestType::class);
        $this->assertInstanceOf(TestType::class, $type);
        $this->assertSame($type, $container->get(TestType::class));
        $this->assertTrue($container->has(TestType::class));
    }

    public function testNotFound(): void
    {
        $container = new BasicAutoWiringContainer($this->getContainer());
        $this->expectException(NotFoundException::class);
        $container->get('notfound');
    }
}
