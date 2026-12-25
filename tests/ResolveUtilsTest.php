<?php

namespace TheCodingMachine\GraphQLite\Tests;

use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\TestCase;
use stdClass;
use TheCodingMachine\GraphQLite\Exceptions\GraphQLAggregateException;
use TheCodingMachine\GraphQLite\Exceptions\GraphQLException;
use TheCodingMachine\GraphQLite\Parameters\MissingArgumentException;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;
use TheCodingMachine\GraphQLite\ResolveUtils;
use TheCodingMachine\GraphQLite\TypeMismatchRuntimeException;
use Throwable;

class ResolveUtilsTest extends TestCase
{
    public function testAssertNull(): void
    {
        $this->expectException(TypeMismatchRuntimeException::class);
        $this->expectExceptionMessage('Unexpected null value for non nullable field. Expected: "String!"');
        ResolveUtils::assertInnerReturnType(null, Type::nonNull(Type::string()));
    }

    public function testAssertList(): void
    {
        $this->expectException(TypeMismatchRuntimeException::class);
        ResolveUtils::assertInnerReturnType(12, Type::nonNull(Type::listOf(Type::string())));
    }

    public function testAssertObjectOk(): void
    {
        ResolveUtils::assertInnerReturnType(new stdClass(), new ObjectType(['name'=>'foo']));
        $this->assertTrue(true);
    }

    public function testResolveParametersInOrder(): void
    {
        $source = new stdClass();
        $parameter = $this->createMock(ParameterInterface::class);
        $parameter->expects($this->once())->method('resolve')
            ->with($source, ['id' => 1], 'context', $this->isInstanceOf(ResolveInfo::class))
            ->willReturn('first');

        $this->assertSame(['first', 'second'], $this->resolveParameters(
            ['a' => $parameter, 'b' => $this->createParameter('second')],
            $source,
        ));
    }

    public function testMissingArgumentIsThrownAtOnceAndWrapped(): void
    {
        $missing = MissingArgumentException::create('id');
        $afterwards = $this->createMock(ParameterInterface::class);
        $afterwards->expects($this->never())->method('resolve');

        try {
            $this->resolveParameters([
                'a' => $this->createParameter(new GraphQLException('Refused')),
                'b' => $this->createParameter($missing),
                'c' => $afterwards,
            ]);
            $this->fail('Expected an exception');
        } catch (MissingArgumentException $e) {
            $this->assertSame('wrapped', $e->getMessage());
            $this->assertSame($missing, $e->getPrevious());
        }
    }

    public function testClientSafeFailuresAreCollected(): void
    {
        $first = new GraphQLException('First');
        $second = new GraphQLException('Second');

        try {
            $this->resolveParameters([
                'a' => $this->createParameter($first),
                'b' => $this->createParameter('value'),
                'c' => $this->createParameter($second),
            ]);
            $this->fail('Expected an exception');
        } catch (GraphQLAggregateException $e) {
            $this->assertSame([$first, $second], $e->getExceptions());
        }
    }

    private function createParameter(mixed $value): ParameterInterface
    {
        $parameter = $this->createStub(ParameterInterface::class);
        if ($value instanceof Throwable) {
            $parameter->method('resolve')->willThrowException($value);
        } else {
            $parameter->method('resolve')->willReturn($value);
        }

        return $parameter;
    }

    /**
     * @param array<string, ParameterInterface> $parameters
     *
     * @return list<mixed>
     */
    private function resolveParameters(array $parameters, object|null $source = null): array
    {
        return ResolveUtils::resolveParameters(
            $parameters,
            $source,
            ['id' => 1],
            'context',
            $this->createStub(ResolveInfo::class),
            static fn (MissingArgumentException $e) => new MissingArgumentException('wrapped', 0, $e),
        );
    }
}
