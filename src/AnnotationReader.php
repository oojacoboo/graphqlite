<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use ReflectionAttribute;
use ReflectionClass;
use ReflectionClassConstant;
use ReflectionEnum;
use ReflectionEnumUnitCase;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\Annotations\AbstractGraphQLElement;
use TheCodingMachine\GraphQLite\Annotations\Decorate;
use TheCodingMachine\GraphQLite\Annotations\EnumValue;
use TheCodingMachine\GraphQLite\Annotations\Exceptions\ClassNotFoundException;
use TheCodingMachine\GraphQLite\Annotations\Exceptions\InvalidParameterException;
use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Factory;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotationInterface;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\Annotations\ParameterAnnotationInterface;
use TheCodingMachine\GraphQLite\Annotations\ParameterAnnotations;
use TheCodingMachine\GraphQLite\Annotations\SourceFieldInterface;
use TheCodingMachine\GraphQLite\Annotations\Type;
use TheCodingMachine\GraphQLite\Annotations\TypeInterface;
use TheCodingMachine\GraphQLite\Directives\EnumTypeDirective;
use TheCodingMachine\GraphQLite\Directives\EnumValueDirective;
use TheCodingMachine\GraphQLite\Directives\InputObjectTypeDirective;
use TheCodingMachine\GraphQLite\Directives\ObjectTypeDirective;
use TheCodingMachine\GraphQLite\Utils\Deprecation;
use Throwable;
use UnitEnum;

use function array_diff_key;
use function array_filter;
use function array_key_exists;
use function array_map;
use function array_merge;
use function array_values;
use function assert;
use function class_exists;
use function count;
use function get_class;
use function is_a;
use function reset;
use function sprintf;
use function str_ireplace;
use function str_replace;
use function strcasecmp;

/** @deprecated Use {@see AttributeReader::all()} or {@see AttributeReader::first()}. Removed in GraphQLite 9. */
class AnnotationReader
{
    private const OLD_NAMESPACE = 'TheCodingMachine\GraphQLite\Annotations\\';
    private const NEW_NAMESPACE = 'TheCodingMachine\GraphQLite\Attributes\\';

    /** @var array<string, (object|null)> */
    private array $methodAnnotationCache = [];

    /** @var array<string, array<object>> */
    private array $methodAnnotationsCache = [];

    /** @var array<string, array<object>> */
    private array $propertyAnnotationsCache = [];

    /**
     * The attribute under its old or its new name, compared as written: a subclass is not found
     *
     * Only an old name loads a class, GraphQLite's own, for the notice about it.
     *
     * @internal
     *
     * @param ReflectionClass<object>|ReflectionMethod|ReflectionParameter|ReflectionClassConstant $element
     * @param class-string<T> $annotationClass
     *
     * @return ReflectionAttribute<T>|null
     *
     * @template T of object
     */
    public static function named(
        ReflectionClass|ReflectionMethod|ReflectionParameter|ReflectionClassConstant $element,
        string $annotationClass,
    ): ReflectionAttribute|null {
        /** @var class-string<T> $oldName */
        $oldName = str_replace(self::NEW_NAMESPACE, self::OLD_NAMESPACE, $annotationClass);
        /** @var class-string<T> $newName */
        $newName = str_replace(self::OLD_NAMESPACE, self::NEW_NAMESPACE, $annotationClass);

        $attribute = $element->getAttributes($oldName)[0] ?? $element->getAttributes($newName)[0] ?? null;
        if ($attribute !== null) {
            Deprecation::oldName($attribute->getName(), $element);
        }

        return $attribute;
    }

    /**
     * The names of the attributes that are one of the given classes or extend it, found without building them
     *
     * For the notices only. A subclass that is not loaded yet is left out: PHP stops when it loads a class it cannot link.
     *
     * @internal
     *
     * @param ReflectionClass<object>|ReflectionMethod|ReflectionParameter $element
     * @param class-string ...$annotationClasses
     *
     * @return list<class-string>
     */
    public static function namesOf(
        ReflectionClass|ReflectionMethod|ReflectionParameter $element,
        string ...$annotationClasses,
    ): array {
        $names = [];
        foreach ($element->getAttributes() as $attribute) {
            $name = $attribute->getName();
            $oldName = str_ireplace(self::NEW_NAMESPACE, self::OLD_NAMESPACE, $name);
            $isLoaded = class_exists($name, false);
            foreach ($annotationClasses as $annotationClass) {
                if (strcasecmp($oldName, $annotationClass) !== 0 && (! $isLoaded || ! is_a($name, $annotationClass, true))) {
                    continue;
                }

                /** @var class-string $attributeClass One of the given classes, or a loaded class that extends one */
                $attributeClass = $name;
                $names[] = $attributeClass;
                break;
            }
        }

        return $names;
    }

    /**
     * An attribute that extends the one that was looked for, where only that very class is read
     *
     * @param ReflectionClass<object>|ReflectionMethod $element
     * @param class-string $annotationClass
     */
    private static function noticeSubclass(ReflectionClass|ReflectionMethod $element, string $annotationClass): void
    {
        foreach (self::namesOf($element, $annotationClass) as $name) {
            if ($element instanceof ReflectionClass && $element->isEnum() && $annotationClass === Type::class && self::changesNothingOnEnum($element, $name)) {
                continue;
            }

            Deprecation::once(sprintf(
                '#[%s] on %s extends #[%s] and is ignored. GraphQLite 9 reads it, so types may appear in the schema. Compare the '
                . 'printed schema when you upgrade, or stop extending the attribute.',
                Deprecation::shortName($name),
                $element instanceof ReflectionMethod
                    ? $element->getDeclaringClass()->getName() . '::' . $element->getName() . '()'
                    : $element->getName(),
                Deprecation::shortName($annotationClass),
            ));
        }
    }

    /**
     * Whether an enum is published the same with and without this attribute, because it needs no #[Type] to be published
     *
     * @param ReflectionClass<object> $refEnum
     * @param class-string $subclass A subclass of {@see Type}
     */
    private static function changesNothingOnEnum(ReflectionClass $refEnum, string $subclass): bool
    {
        try {
            $type = $refEnum->getAttributes($subclass)[0]->newInstance();
            assert($type instanceof Type);
            /** @var class-string<UnitEnum> $enumClass */
            $enumClass = $refEnum->getName();

            return ($type->getName() ?? $refEnum->getShortName()) === $refEnum->getShortName()
                && $type->getDescription() === null
                && (! $type->useEnumValues() || (string) (new ReflectionEnum($enumClass))->getBackingType() !== 'string');
        } catch (Throwable) {
            // It was not built before, so an error in it must not stop the build.
            return false;
        }
    }

    /**
     * Returns a class annotation. Does not look in the parent class.
     *
     * @param ReflectionClass<object> $refClass
     * @param class-string<T> $annotationClass
     *
     * @return T|null
     *
     * @throws ClassNotFoundException
     *
     * @template T of object
     */
    private function getClassAnnotation(ReflectionClass $refClass, string $annotationClass): object|null
    {
        $attribute = self::named($refClass, $annotationClass);
        if (! $attribute) {
            self::noticeSubclass($refClass, $annotationClass);

            return null;
        }
        $instance = $attribute->newInstance();
        assert($instance instanceof $annotationClass);
        return $instance;
    }

    /**
     * Returns a method annotation and handles correctly errors.
     *
     * @param class-string $annotationClass
     */
    private function getMethodAnnotation(ReflectionMethod $refMethod, string $annotationClass): object|null
    {
        $cacheKey = $refMethod->getDeclaringClass()->getName() . '::' . $refMethod->getName() . '_' . $annotationClass;
        if (array_key_exists($cacheKey, $this->methodAnnotationCache)) {
            return $this->methodAnnotationCache[$cacheKey];
        }

        $attribute = self::named($refMethod, $annotationClass);
        if (! $attribute) {
            $this->methodAnnotationCache[$cacheKey] = null;
            if ($annotationClass === Factory::class || $annotationClass === Decorate::class) {
                self::noticeSubclass($refMethod, $annotationClass);
            }

            return null;
        }
        $this->methodAnnotationCache[$cacheKey] = $attribute->newInstance();

        return $this->methodAnnotationCache[$cacheKey];
    }

    /**
     * Returns the class annotations. Finds in the parents too.
     *
     * @param ReflectionClass<T> $refClass
     * @param class-string<A> $annotationClass
     *
     * @return A[]
     *
     * @template T of object
     * @template A of object
     */
    public function getClassAnnotations(ReflectionClass $refClass, string $annotationClass, bool $inherited = true): array
    {
        $toAddAnnotations = [];
        do {
            /** @var A[] $attributes */
            $attributes = array_map(
                static function ($attribute) use ($refClass) {
                    Deprecation::oldName($attribute->getName(), $refClass);

                    return $attribute->newInstance();
                },
                array_filter($refClass->getAttributes(), static function ($annotation) use ($annotationClass): bool {
                    return is_a($annotation->getName(), $annotationClass, true);
                }),
            );
            if (count($attributes) > 0) {
                $toAddAnnotations[] = $attributes;
            }
            $refClass = $refClass->getParentClass();
        } while ($inherited && $refClass);

        if (count($toAddAnnotations) > 0) {
            return array_merge(...$toAddAnnotations);
        }

        return [];
    }

    /**
     * @param ReflectionClass<T> $refClass
     *
     * @throws ClassNotFoundException
     *
     * @template T of object
     */
    public function getTypeAnnotation(ReflectionClass $refClass): TypeInterface|null
    {
        try {
            $type = $this->getClassAnnotation($refClass, Type::class);

            if ($type !== null && $type->isSelfType()) {
                $type->setClass($refClass->getName());
            }
        } catch (ClassNotFoundException $e) {
            throw ClassNotFoundException::wrapException($e, $refClass->getName());
        }

        return $type;
    }

    /**
     * @param ReflectionClass<T> $refClass
     *
     * @return array<int,Input>
     *
     * @throws ClassNotFoundException
     *
     * @template T of object
     */
    public function getInputAnnotations(ReflectionClass $refClass): array
    {
        try {
            /** @var array<int,Input> $inputs */
            $inputs = $this->getClassAnnotations($refClass, Input::class, false);
            foreach ($inputs as $input) {
                $input->setClass($refClass->getName());
            }
        } catch (ClassNotFoundException $e) {
            throw ClassNotFoundException::wrapException($e, $refClass->getName());
        }

        return $inputs;
    }

    /**
     * @param ReflectionClass<T> $refClass
     *
     * @throws ClassNotFoundException
     *
     * @template T of object
     */
    public function getExtendTypeAnnotation(ReflectionClass $refClass): ExtendType|null
    {
        try {
            $extendType = $this->getClassAnnotation($refClass, ExtendType::class);
        } catch (ClassNotFoundException $e) {
            throw ClassNotFoundException::wrapExceptionForExtendTag($e, $refClass->getName());
        }

        return $extendType;
    }

    /**
     * Returns the {@see EnumValue} attribute declared on a PHP enum case, or null when no
     * attribute is present. Callers use this to resolve the explicit description and deprecation
     * reason before falling back to docblock parsing.
     */
    public function getEnumValueAnnotation(ReflectionEnumUnitCase $refCase): EnumValue|null
    {
        $attribute = self::named($refCase, EnumValue::class);
        if ($attribute === null) {
            return null;
        }

        $instance = $attribute->newInstance();
        assert($instance instanceof EnumValue);

        return $instance;
    }

    /** @param class-string<AbstractGraphQLElement> $annotationClass */
    public function getGraphQLElementAnnotation(ReflectionMethod $refMethod, string $annotationClass): AbstractGraphQLElement|null
    {
        $queryAnnotation = $this->getMethodAnnotation($refMethod, $annotationClass);
        assert($queryAnnotation instanceof AbstractGraphQLElement || $queryAnnotation === null);

        return $queryAnnotation;
    }

    /**
     * @param ReflectionClass<T> $refClass
     *
     * @return SourceFieldInterface[]
     *
     * @template T of object
     */
    public function getSourceFields(ReflectionClass $refClass): array
    {
        /** @var SourceFieldInterface[] $sourceFields */
        $sourceFields = $this->getClassAnnotations($refClass, SourceFieldInterface::class);

        return $sourceFields;
    }

    public function getFactoryAnnotation(ReflectionMethod $refMethod): Factory|null
    {
        $factoryAnnotation = $this->getMethodAnnotation($refMethod, Factory::class);
        assert($factoryAnnotation instanceof Factory || $factoryAnnotation === null);

        return $factoryAnnotation;
    }

    public function getDecorateAnnotation(ReflectionMethod $refMethod): Decorate|null
    {
        $decorateAnnotation = $this->getMethodAnnotation($refMethod, Decorate::class);
        assert($decorateAnnotation instanceof Decorate || $decorateAnnotation === null);

        return $decorateAnnotation;
    }

    /**
     * @param ReflectionParameter[] $refParameters
     *
     * @return array<string, ParameterAnnotations>
     *
     * @throws InvalidParameterException
     */
    public function getParameterAnnotationsPerParameter(array $refParameters): array
    {
        if (empty($refParameters)) {
            return [];
        }

        /** @var array<string, array<int,ParameterAnnotationInterface>> $parameterAnnotationsPerParameter */
        $parameterAnnotationsPerParameter = [];

        // resolve parameter annotations targeted to method
        $firstParam = reset($refParameters);
        $method = $firstParam->getDeclaringFunction();
        assert($method instanceof ReflectionMethod);

        $parameterAnnotations = $this->getMethodAnnotations($method, ParameterAnnotationInterface::class);
        foreach ($parameterAnnotations as $parameterAnnotation) {
            Deprecation::once(
                "Using '" . ParameterAnnotationInterface::class . "' over methods is deprecated. " .
                "Found attribute '" . $parameterAnnotation::class .
                "' over '" . $method->getDeclaringClass()->getName() . ':' . $method->getName() . "'. " .
                "Please target annotation to the parameter '$" . $parameterAnnotation->getTarget() . "' instead. " .
                'GraphQLite 9 no longer reads it there, so a validation or default it adds would stop working.',
            );

            $parameterAnnotationsPerParameter[$parameterAnnotation->getTarget()][] = $parameterAnnotation;
        }

        // Let's check that the referenced parameters actually do exist:
        $parametersByKey = [];
        foreach ($refParameters as $refParameter) {
            $parametersByKey[$refParameter->getName()] = true;
        }
        $diff = array_diff_key($parameterAnnotationsPerParameter, $parametersByKey);
        if (count($diff) > 0) {
            foreach ($diff as $parameterName => $parameterAnnotations) {
                throw InvalidParameterException::parameterNotFound($parameterName, get_class($parameterAnnotations[0]), $method);
            }
        }

        // resolve parameter annotations targeted to parameter
        foreach ($refParameters as $refParameter) {
            $attributes = $refParameter->getAttributes();
            $parameterAnnotationsPerParameter[$refParameter->getName()] = [...$parameterAnnotationsPerParameter[$refParameter->getName()] ??
                [],
                ...array_map(
                    static function ($attribute) use ($refParameter) {
                        Deprecation::oldName($attribute->getName(), $refParameter);

                        return $attribute->newInstance();
                    },
                    array_filter($attributes, static function ($annotation): bool {
                        return is_a($annotation->getName(), ParameterAnnotationInterface::class, true);
                    }),
                ),
            ];
        }

        $attributesPerParameter = [];
        foreach ($refParameters as $refParameter) {
            $name = $refParameter->getName();
            $attributesPerParameter[$name] = new ParameterAnnotations($parameterAnnotationsPerParameter[$name], $refParameter);
        }

        return $attributesPerParameter;
    }

    /**
     * The {@see ObjectTypeDirective}s on a class.
     *
     * @param ReflectionClass<T> $refClass
     *
     * @return list<ObjectTypeDirective>
     *
     * @template T of object
     */
    public function getObjectTypeDirectives(ReflectionClass $refClass): array
    {
        return array_values($this->getClassAnnotations($refClass, ObjectTypeDirective::class, false));
    }

    /**
     * The {@see InputObjectTypeDirective}s on a class.
     *
     * @param ReflectionClass<T> $refClass
     *
     * @return list<InputObjectTypeDirective>
     *
     * @template T of object
     */
    public function getInputObjectTypeDirectives(ReflectionClass $refClass): array
    {
        return array_values($this->getClassAnnotations($refClass, InputObjectTypeDirective::class, false));
    }

    /**
     * The {@see EnumTypeDirective}s on an enum.
     *
     * @param ReflectionClass<T> $refClass
     *
     * @return list<EnumTypeDirective>
     *
     * @template T of object
     */
    public function getEnumTypeDirectives(ReflectionClass $refClass): array
    {
        return array_values($this->getClassAnnotations($refClass, EnumTypeDirective::class, false));
    }

    /**
     * The {@see EnumValueDirective}s on an enum case.
     *
     * @return list<EnumValueDirective>
     */
    public function getEnumValueDirectives(ReflectionEnumUnitCase $refCase): array
    {
        return array_map(
            static fn (ReflectionAttribute $attribute): EnumValueDirective => $attribute->newInstance(),
            $refCase->getAttributes(EnumValueDirective::class, ReflectionAttribute::IS_INSTANCEOF),
        );
    }

    public function getMiddlewareAnnotations(ReflectionMethod|ReflectionProperty $reflection): MiddlewareAnnotations
    {
        if ($reflection instanceof ReflectionMethod) {
            $middlewareAnnotations = $this->getMethodAnnotations($reflection, MiddlewareAnnotationInterface::class);
        } else {
            $middlewareAnnotations = $this->getPropertyAnnotations($reflection, MiddlewareAnnotationInterface::class);
        }

        return new MiddlewareAnnotations($middlewareAnnotations, $reflection);
    }

    /**
     * Returns the method's annotations.
     *
     * @param class-string<T> $annotationClass
     *
     * @return array<int, T>
     *
     * @template T of object
     */
    public function getMethodAnnotations(ReflectionMethod $refMethod, string $annotationClass): array
    {
        $cacheKey = $refMethod->getDeclaringClass()->getName() . '::' . $refMethod->getName() . '_s_' . $annotationClass;
        if (isset($this->methodAnnotationsCache[$cacheKey])) {
            /** @var array<int, T> $annotations */
            $annotations = $this->methodAnnotationsCache[$cacheKey];

            return $annotations;
        }

        $attributes = $refMethod->getAttributes();
        /** @var array<int, T> $toAddAnnotations */
        $toAddAnnotations = [
            ...array_map(
                static function ($attribute) use ($refMethod) {
                    Deprecation::oldName($attribute->getName(), $refMethod);

                    return $attribute->newInstance();
                },
                array_filter($attributes, static function ($annotation) use ($annotationClass): bool {
                    return is_a($annotation->getName(), $annotationClass, true);
                }),
            ),
        ];

        $this->methodAnnotationsCache[$cacheKey] = $toAddAnnotations;

        return $toAddAnnotations;
    }

    /**
     * Returns the property's annotations.
     *
     * @param class-string<T> $annotationClass
     *
     * @return array<int, T>
     *
     * @template T of object
     */
    public function getPropertyAnnotations(ReflectionProperty $refProperty, string $annotationClass): array
    {
        $cacheKey = $refProperty->getDeclaringClass()->getName() . '::' . $refProperty->getName() . '_s_' . $annotationClass;
        if (isset($this->propertyAnnotationsCache[$cacheKey])) {
            /** @var array<int, T> $annotations */
            $annotations = $this->propertyAnnotationsCache[$cacheKey];

            return $annotations;
        }

        $attributes = $refProperty->getAttributes();
        /** @var array<int, T> $toAddAnnotations */
        $toAddAnnotations = [
            ...array_map(
                static function ($attribute) use ($refProperty) {
                    Deprecation::oldName($attribute->getName(), $refProperty);

                    return $attribute->newInstance();
                },
                array_filter($attributes, static function ($annotation) use ($annotationClass): bool {
                    return is_a($annotation->getName(), $annotationClass, true);
                }),
            ),
        ];

        $this->propertyAnnotationsCache[$cacheKey] = $toAddAnnotations;

        return $toAddAnnotations;
    }
}
