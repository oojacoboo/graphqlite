<?php

namespace TheCodingMachine\GraphQLite\Tests\Middlewares;

use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use TheCodingMachine\GraphQLite\Middlewares\ServiceResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourceMethodResolver;
use stdClass;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestType;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;

class SourceResolverTest extends TestCase
{

    public function testExceptionInInvoke()
    {
        $sourceResolver = new SourceMethodResolver(new ReflectionMethod(TestType::class, 'customField'));
        $this->expectException(GraphQLRuntimeException::class);
        $sourceResolver(null);
    }

    public function testToString()
    {
        $sourceResolver = new SourceMethodResolver(new ReflectionMethod(TestType::class, 'customField'));

        $this->assertSame('TheCodingMachine\GraphQLite\Tests\Fixtures\TestType::customField()', $sourceResolver->toString());
    }

    public function testServiceResolverPassesTheArguments(): void
    {
        $service = new self('service');
        $resolver = new ServiceResolver([$service, 'join']);

        $this->assertFalse($resolver->passesSource());
        $this->assertSame($service, $resolver->executionSource(new stdClass()));
        $this->assertSame([1, 2], $resolver(new stdClass(), 1, 2));
        $this->assertSame(self::class . '::join()', $resolver->toString());
    }

    public function testServiceResolverPassesTheSourceFirst(): void
    {
        $source = new stdClass();
        $resolver = new ServiceResolver([new self('service'), 'join'], passesSource: true);

        $this->assertTrue($resolver->passesSource());
        $this->assertSame($source, $resolver->executionSource($source));
        $this->assertSame([$source, 1, 2], $resolver($source, 1, 2));
    }

    /** @return list<mixed> */
    public function join(mixed ...$arguments): array
    {
        return $arguments;
    }
}
