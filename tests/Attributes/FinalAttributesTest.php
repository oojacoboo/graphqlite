<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Attributes;

use Attribute;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use TheCodingMachine\GraphQLite\Attributes\Query;

use function basename;
use function dirname;
use function glob;

final class FinalAttributesTest extends TestCase
{
    public function testEveryAttributeIsFinal(): void
    {
        $query = new ReflectionClass(Query::class);
        $attributes = [];
        $open = [];
        foreach (glob(dirname((string) $query->getFileName()) . '/*.php') as $file) {
            $class = new ReflectionClass($query->getNamespaceName() . '\\' . basename($file, '.php'));
            if ($class->getAttributes(Attribute::class) === []) {
                continue;
            }

            $attributes[] = $class->getName();
            if (! $class->isFinal()) {
                $open[] = $class->getName();
            }
        }

        $this->assertContains(Query::class, $attributes);
        $this->assertSame([], $open);
    }
}
