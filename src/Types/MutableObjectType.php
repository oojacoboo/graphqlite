<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Types;

use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\ObjectType;
use Throwable;

use function assert;

/**
 * An object type built from the #[Type] attribute
 *
 * @phpstan-import-type ObjectConfig from ObjectType
 */
class MutableObjectType extends ObjectType implements MutableInterface
{
    use MutableTrait;

    /**
     * @param ObjectConfig $config
     * @param class-string|null $className
     */
    public function __construct(array $config, string|null $className = null)
    {
        $this->status = self::STATUS_PENDING;

        parent::__construct($config);

        $this->className = $className;
    }

    /** @return array<int, InterfaceType> */
    public function getInterfaces(): array
    {
        try {
            return parent::getInterfaces();
        } catch (Throwable $e) {
            // webonyx starts from an empty list, which the next caller would take for the whole one
            $unsetInterfaces = function (): void {
                unset($this->interfaces);
            };
            $unsetInterfaces = $unsetInterfaces->bindTo($this, ObjectType::class);
            assert($unsetInterfaces !== null);
            $unsetInterfaces();

            throw $e;
        }
    }

    public function implementsInterface(InterfaceType $interfaceType): bool
    {
        // Not $this: an override of getInterfaces() may call this method.
        self::getInterfaces();

        return parent::implementsInterface($interfaceType);
    }
}
