<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\Directive;
use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\Type;
use GraphQL\Type\SchemaConfig;
use GraphQL\Utils\InterfaceImplementations;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapperInterface;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperInterface;
use TheCodingMachine\GraphQLite\Mappers\TypeNotFoundException;
use TheCodingMachine\GraphQLite\Types\RootObjectType;
use TheCodingMachine\GraphQLite\Types\TypeResolver;
use TheCodingMachine\GraphQLite\Utils\UncalledMethods;
use Throwable;

/**
 * A GraphQL schema that takes into constructor argument a QueryProvider.
 *
 * TODO: turn this into a SchemaFactory (cleaner than extending a class)
 */
class Schema extends \GraphQL\Type\Schema
{
    /**
     * @param array<Directive> $directives Custom directive definitions to add alongside webonyx's
     *                                      standard ones.
     */
    public function __construct(
        QueryProviderInterface $queryProvider,
        RecursiveTypeMapperInterface $recursiveTypeMapper,
        TypeResolver $typeResolver,
        RootTypeMapperInterface $rootTypeMapper,
        SchemaConfig|null $config = null,
        array $directives = [],
    )
    {
        UncalledMethods::refuseInQueryProvider($queryProvider);

        if ($config === null) {
            $config = SchemaConfig::create();
        }

        $rootTypes = [];
        foreach (Operation::cases() as $operation) {
            $rootTypes[$operation->value] = new RootObjectType([
                'name' => $operation->value,
                'fields' => static function () use ($queryProvider, $operation): array {
                    $fields = $queryProvider->getFields($operation);

                    return $fields === [] ? [self::createPlaceholder($operation)] : $fields;
                },
            ], static fn (string $name) => $queryProvider instanceof LazyQueryProviderInterface ? $queryProvider->findField($operation, $name) : null);
        }

        $config->setQuery($rootTypes[Operation::Query->value]);
        $config->setMutation($rootTypes[Operation::Mutation->value]);
        $config->setSubscription($rootTypes[Operation::Subscription->value]);

        $config->setTypes(static function () use ($recursiveTypeMapper) {
            return $recursiveTypeMapper->getOutputTypes();
        });

        // Without a list, webonyx builds every type above to look for replacements of the built-in scalars, the first time
        // one is used. The type mappers never return a scalar there, so there is nothing to find.
        if ($config->getScalarOverrides() === null) {
            $config->setScalarOverrides([]);
        }

        $isEverythingBuilt = false;
        $config->setTypeLoader(static function (string $name) use ($rootTypes, $recursiveTypeMapper, $rootTypeMapper, &$isEverythingBuilt) {
            // We need to find a type FROM a GraphQL type name
            if (isset($rootTypes[$name])) {
                return $rootTypes[$name];
            }

            try {
                return $rootTypeMapper->mapNameToType($name);
            } catch (TypeNotFoundException $exception) {
                // The other types are built for a name that nothing knows yet, not for one that a mistake keeps from being mapped
                if ($isEverythingBuilt || $exception->getMistake() !== null) {
                    throw $exception;
                }
            }

            // Unions and generated interfaces and objects have no name to look up until something that uses them is built.
            $isEverythingBuilt = true;
            try {
                foreach ($rootTypes as $rootType) {
                    $rootType->getFields();
                }
                $recursiveTypeMapper->getOutputTypes();
            } catch (Throwable $e) {
                // A later request would take a type that was not reached for one that does not exist
                $isEverythingBuilt = false;

                throw $e;
            }

            return $rootTypeMapper->mapNameToType($name);
        });

        // Register custom directives so they show up in introspection and SDL. webonyx drops its
        // standard directives once this list is set, so include them too: whatever the config
        // already had, or webonyx's defaults.
        if ($directives !== []) {
            $config->setDirectives([
                ...($config->getDirectives() ?? Directive::builtInDirectives()),
                ...$directives,
            ]);
        }

        $typeResolver->registerSchema($this);

        parent::__construct($config);
    }

    /** GraphQL refuses an object type without fields */
    private static function createPlaceholder(Operation $operation): FieldDefinition
    {
        [$name, $plural] = match ($operation) {
            Operation::Query => ['query', 'queries'],
            Operation::Mutation => ['mutation', 'mutations'],
            Operation::Subscription => ['subscription', 'subscriptions'],
        };

        return new FieldDefinition([
            'name' => 'dummy' . $operation->value,
            'type' => Type::string(),
            'description' => 'A placeholder query used by thecodingmachine/graphqlite when there are no declared ' . $plural . '.',
            'resolve' => static fn (): string => 'This is a placeholder ' . $name . '. Please create a ' . $name . ' using the "' . $operation->value . '" attribute.',
        ]);
    }

    public function getImplementations(InterfaceType $abstractType): InterfaceImplementations
    {
        // webonyx starts from an empty list and then builds every type, so a type that fails would leave the list empty.
        $this->getTypeMap();

        return parent::getImplementations($abstractType);
    }
}
