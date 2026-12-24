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
use function reset;

/**
 * A list of annotations that implement the ParameterAnnotation interface
 *
 * @deprecated Use {@see AttributeBag}, which reads attributes without a library interface too. Removed in GraphQLite 9.
 */
class ParameterAnnotations extends AttributeBag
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
     * @param class-string<T> $className
     *
     * @return array<int,T>
     *
     * @template T of ParameterAnnotationInterface
     */
    public function getAnnotationsByType(string $className): array
    {
        $annotations = array_filter($this->given, static function (object $annotation) use ($className) {
            return $annotation instanceof ParameterAnnotationInterface && $annotation instanceof $className;
        });
        if ($annotations === []) {
            Deprecation::unknownAttributeClass($className);
        }

        return $annotations;
    }

    /**
     * Returns at most 1 annotation of the $className type.
     *
     * @deprecated Use {@see AttributeBag::get()}. Removed in GraphQLite 9.
     *
     * @param class-string<T> $className
     *
     * @return T|null
     *
     * @template T of ParameterAnnotationInterface
     */
    public function getAnnotationByType(string $className): ParameterAnnotationInterface|null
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

    /**
     * @deprecated Ask for the class you need with {@see AttributeBag::all()}. Removed in GraphQLite 9.
     *
     * @return array<int,ParameterAnnotationInterface>
     */
    public function getAllAnnotations(): array
    {
        return array_filter(
            $this->given,
            static fn (object $annotation): bool => $annotation instanceof ParameterAnnotationInterface,
        );
    }

    /** @deprecated Build one with every attribute: new AttributeBag([...]). Removed in GraphQLite 9. */
    public function merge(ParameterAnnotations $parameterAnnotations): void
    {
        $this->given = [...$this->given, ...$parameterAnnotations->given];
    }

    /** @internal */
    public function firstGiven(): object|null
    {
        return reset($this->given) ?: null;
    }

    protected function isGiven(string $attributeName): bool
    {
        return is_a($attributeName, ParameterAnnotationInterface::class, true);
    }
}
