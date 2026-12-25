<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use Error;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use TheCodingMachine\GraphQLite\Annotations\Field;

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
}
