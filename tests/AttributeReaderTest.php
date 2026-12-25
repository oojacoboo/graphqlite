<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use Attribute;
use Exception;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionClassConstant;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\Annotations\AbstractGraphQLElement;
use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\AttributeReader;
use TheCodingMachine\GraphQLite\Attributes;

final class AttributeReaderTest extends TestCase
{
    public function testReadsEveryAttributeInOrder(): void
    {
        $method = new ReflectionMethod(ReadElements::class, 'guarded');

        $names = [];
        foreach (AttributeReader::all($method, Right::class) as $right) {
            $names[] = $right->getName();
        }

        $this->assertSame(['FIRST', 'SECOND'], $names);
        $this->assertSame('FIRST', AttributeReader::first($method, Right::class)?->getName());
    }

    public function testMatchesSubclassesAndBothNames(): void
    {
        $method = new ReflectionMethod(ReadElements::class, 'guarded');

        $this->assertInstanceOf(Query::class, AttributeReader::first($method, AbstractGraphQLElement::class));
        $this->assertInstanceOf(Query::class, AttributeReader::first($method, Query::class));
        $this->assertInstanceOf(Query::class, AttributeReader::first($method, Attributes\Query::class));
    }

    public function testReadsEveryKindOfElement(): void
    {
        $elements = [
            new ReflectionClass(ReadElements::class),
            new ReflectionClassConstant(ReadElements::class, 'CONSTANT'),
            new ReflectionProperty(ReadElements::class, 'property'),
            new ReflectionParameter([ReadElements::class, 'plain'], 'parameter'),
        ];

        foreach ($elements as $element) {
            $this->assertInstanceOf(Marked::class, AttributeReader::first($element, Marked::class), $element::class);
            $this->assertCount(1, AttributeReader::all($element, Marked::class), $element::class);
        }
    }

    public function testAnswersNothingWithoutTheAttribute(): void
    {
        $method = new ReflectionMethod(ReadElements::class, 'plain');

        $this->assertNull(AttributeReader::first($method, Query::class));
        $this->assertSame([], AttributeReader::all($method, Query::class));
    }

    public function testFirstBuildsNoOther(): void
    {
        $method = new ReflectionMethod(ReadElements::class, 'failing');

        $this->assertInstanceOf(Failing::class, AttributeReader::first($method, Failing::class));

        $this->expectExceptionMessage('built');
        AttributeReader::all($method, Failing::class);
    }
}

#[Attribute]
class Marked
{
}

#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Failing
{
    public function __construct(bool $fails)
    {
        if ($fails) {
            throw new Exception('built');
        }
    }
}

#[Marked]
#[MissingAttributeClass]
class ReadElements
{
    #[Marked]
    public const CONSTANT = 1;

    #[Marked]
    public int $property = 1;

    #[Query]
    #[Right('FIRST')]
    #[Right('SECOND')]
    #[MissingAttributeClass]
    public function guarded(): void
    {
    }

    public function plain(#[Marked] int $parameter): void
    {
    }

    #[Failing(false)]
    #[Failing(true)]
    public function failing(): void
    {
    }
}
