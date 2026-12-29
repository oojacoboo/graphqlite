<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

use InvalidArgumentException;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;
use TheCodingMachine\GraphQLite\Attributes\AbstractSourceField;
use TheCodingMachine\GraphQLite\Attributes\ExtendType;

use function sprintf;

trait CannotMapTypeTrait
{
    private bool $locationInfoAdded = false;

    public function addParamInfo(ReflectionParameter $parameter): void
    {
        $declaringClass = $parameter->getDeclaringClass();

        if ($declaringClass === null) {
            throw new InvalidArgumentException('Parameter passed must be a parameter of a method, not a parameter of a function.');
        }
        if ($this->locationInfoAdded !== false) {
            return;
        }

        $this->locationInfoAdded = true;
        $this->message = sprintf(
            'For parameter $%s, in %s::%s, %s',
            $parameter->getName(),
            $declaringClass->getName(),
            $parameter->getDeclaringFunction()->getName(),
            $this->message,
        );
    }

    public function addReturnInfo(ReflectionMethod $method): void
    {
        if ($this->locationInfoAdded !== false) {
            return;
        }

        $this->locationInfoAdded = true;
        $this->message = sprintf(
            'For return type of %s::%s, %s',
            $method->getDeclaringClass()->getName(),
            $method->getName(),
            $this->message,
        );
    }

    /** @param ReflectionClass<object> $class */
    public function addSourceFieldInfo(ReflectionClass $class, AbstractSourceField $sourceField): void
    {
        if ($this->locationInfoAdded !== false) {
            return;
        }

        $this->locationInfoAdded = true;
        $this->message = sprintf(
            'For #[SourceField] "%s" declared in "%s", %s',
            $sourceField->getName(),
            $class->getName(),
            $this->message,
        );
    }

    /** @param ReflectionClass<object> $class */
    public function addExtendTypeInfo(ReflectionClass $class, ExtendType $extendType): void
    {
        if ($this->locationInfoAdded !== false) {
            return;
        }

        $this->locationInfoAdded = true;
        $this->message = 'For ' . self::extendTypeToString($extendType) . ' attribute declared in class "' . $class->getName() . '", ' . $this->message;
    }

    private static function extendTypeToString(ExtendType $extendType): string
    {
        $argument = 'class: "' . ($extendType->getClass() ?? '') . '"';
        $name = $extendType->getName();
        if ($name !== null) {
            $argument = 'name: "' . $name . '"';
        }

        return '#[ExtendType(' . $argument . ')]';
    }
}
