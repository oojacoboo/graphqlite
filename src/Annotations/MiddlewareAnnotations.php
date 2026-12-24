<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\Attributes\AttributeBag;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_filter;
use function array_pop;
use function count;
use function is_a;

/**
 * A list of annotations that implement the MiddlewareAnnotation interface
 *
 * Removed in GraphQLite 9: type against {@see AttributeBag}, its parent, which reads attributes without a library interface
 * too.
 */
class MiddlewareAnnotations extends AttributeBag
{
    /** @param array<int, object> $annotations */
    public function __construct(array $annotations, ReflectionMethod|ReflectionProperty|ReflectionParameter|null $element = null)
    {
        parent::__construct($annotations, $element);
    }

    /**
     * Return annotations of the $className type
     *
     * @deprecated Use {@see AttributeBag::all()}. Removed in GraphQLite 9.
     *
     * @param class-string<TAnnotation> $className
     *
     * @return array<int, TAnnotation>
     *
     * @template TAnnotation of MiddlewareAnnotationInterface
     */
    public function getAnnotationsByType(string $className): array
    {
        Deprecation::loadAttributeClass($className);

        return array_filter($this->given, static function (object $annotation) use ($className) {
            return $annotation instanceof MiddlewareAnnotationInterface && $annotation instanceof $className;
        });
    }

    /**
     * Returns at most 1 annotation of the $className type.
     *
     * @deprecated Use {@see AttributeBag::get()}. Removed in GraphQLite 9.
     *
     * @param class-string<TAnnotation> $className
     *
     * @return TAnnotation|null
     *
     * @template TAnnotation of MiddlewareAnnotationInterface
     */
    public function getAnnotationByType(string $className): MiddlewareAnnotationInterface|null
    {
        $annotations = $this->getAnnotationsByType($className);
        $count = count($annotations);
        if ($count > 1) {
            throw TooManyAnnotationsException::forClass($className);
        }

        if ($count === 0) {
            return null;
        }

        return array_pop($annotations);
    }

    protected function isGiven(string $attributeName): bool
    {
        return is_a($attributeName, MiddlewareAnnotationInterface::class, true);
    }
}
