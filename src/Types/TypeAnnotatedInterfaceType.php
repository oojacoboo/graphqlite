<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Types;

use GraphQL\Type\Definition\ResolveInfo;
use InvalidArgumentException;
use TheCodingMachine\GraphQLite\FieldsBuilder;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapperInterface;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function get_class;
use function get_debug_type;
use function gettype;
use function is_object;
use function sprintf;

/**
 * An object type built from the Type annotation
 *
 * @deprecated Check for a {@see MutableInterfaceType} whose getMappedClassName() is not null. Removed in
 *     GraphQLite 9.
 */
class TypeAnnotatedInterfaceType extends MutableInterfaceType
{
    /**
     * @param class-string<object> $className
     * @param RecursiveTypeMapperInterface $recursiveTypeMapper
     */
    public function __construct(string $className, array $config,private RecursiveTypeMapperInterface $recursiveTypeMapper)
    {
        parent::__construct($config, $className);
    }

    /**
     * @param class-string<object> $className
     */
    public static function createFromAnnotatedClass(string $typeName, string $className, ?object $annotatedObject, FieldsBuilder $fieldsBuilder, RecursiveTypeMapperInterface $recursiveTypeMapper): self
    {
        return new self($className, [
            'name' => $typeName,
            'fields' => static function () use ($annotatedObject, $className, $fieldsBuilder, $typeName) {
                // There is no need for an interface that extends another interface to get all its fields.
                // Indeed, if the interface is used, the extended interfaces will be used too. Therefore, fetching the fields
                // and putting them in the child interface is a waste of resources.
                /*$interfaces = ReflectionInterfaceUtils::getDirectlyImplementedInterfaces(new ReflectionClass($className));

                $fieldsArray = [];
                foreach ($interfaces as $interfaceName => $interface) {
                    if (! $recursiveTypeMapper->canMapClassToType($interfaceName)) {
                        continue;
                    }

                    $interfaceType = $recursiveTypeMapper->mapClassToType($interfaceName, null);
                    $fieldsArray[] = $interfaceType->getFields();
                }

                if (! empty($fieldsArray)) {
                    $interfaceFields = array_merge(...$fieldsArray);
                } else {
                    $interfaceFields = [];
                }*/

                if ($annotatedObject !== null) {
                    $fields = $fieldsBuilder->getFields($annotatedObject, $typeName);
                } else {
                    $fields = $fieldsBuilder->getSelfFields($className, $typeName);
                }

                //$fields += $interfaceFields;

                return $fields;
            }
        ], $recursiveTypeMapper);
    }

    /**
     * Resolves concrete ObjectType for given object value
     *
     * @param mixed $objectValue
     * @param mixed[] $context
     *
     */
    public function resolveType($objectValue, $context, ResolveInfo $info): MutableObjectType
    {
        if (! is_object($objectValue)) {
            throw new InvalidArgumentException('Expected object for resolveType. Got: "' . gettype($objectValue) . '"');
        }

        $className = get_class($objectValue);

        if ($this->recursiveTypeMapper->canMapClassToType($className)) {
            return $this->recursiveTypeMapper->mapClassToType($className, null);
        }

        $interfaceName = $this->getMappedClassName();
        if (
            $interfaceName !== null
            && $this->recursiveTypeMapper instanceof RecursiveTypeMapper
            && $this->recursiveTypeMapper->hasMappedImplementation($interfaceName)
        ) {
            Deprecation::once(sprintf(
                '%s was returned for GraphQL interface "%s" but has no GraphQL type, while other classes implementing it have one. '
                . 'GraphQLite 9 throws here. Add #[Type] to it.',
                get_debug_type($objectValue),
                $this->name,
            ));
        }

        return $this->recursiveTypeMapper->getGeneratedObjectTypeFromInterfaceType($this);
    }
}
