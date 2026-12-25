<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use Error;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;

final class FieldTest extends TestCase
{
    public function testPrefetchMethodIsRefused(): void
    {
        $post = new class {
            #[Field(prefetchMethod: 'prefetchTags')]
            public function getTags(array $tags): array
            {
                return $tags;
            }
        };
        $attribute = (new ReflectionMethod($post, 'getTags'))->getAttributes(Field::class)[0];

        $this->expectException(Error::class);
        $this->expectExceptionMessage('Unknown named parameter $prefetchMethod');
        $attribute->newInstance();
    }

    public function testPrefetchMethodIsRefusedInTheArray(): void
    {
        $this->expectException(GraphQLRuntimeException::class);
        $this->expectExceptionMessage("#[Field(prefetchMethod: ...)] was removed in GraphQLite 9. Put #[Prefetch('prefetchTags')] on the parameter that receives the data.");
        new Field(['prefetchMethod' => 'prefetchTags']);
    }
}
