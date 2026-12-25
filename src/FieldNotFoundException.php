<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use RuntimeException;
use TheCodingMachine\GraphQLite\Utils\FieldAccessorPrefixes;

use function implode;
use function sprintf;
use function ucfirst;

class FieldNotFoundException extends RuntimeException
{
    public static function missingField(string $className, string $fieldName, FieldAccessorPrefixes $prefixes = new FieldAccessorPrefixes()): self
    {
        $candidates = [sprintf('"%s::%s()"', $className, $fieldName)];
        foreach ($prefixes->getters as $prefix) {
            $candidates[] = sprintf('"%s::%s%s()"', $className, $prefix, ucfirst($fieldName));
        }

        $candidates[] = sprintf('"%s::$%s"', $className, $fieldName);

        return new self(sprintf(
            'Could not find a public method, getter or property for field "%s". Looked for: %s',
            $fieldName,
            implode(', ', $candidates),
        ));
    }

    public static function wrapWithCallerInfo(self $e, string $className): self
    {
        return new self(sprintf(
            'There is an issue with a #[SourceField] attribute in class "%s": %s',
            $className,
            $e->getMessage(),
        ), 0, $e);
    }
}
