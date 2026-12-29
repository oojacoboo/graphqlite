<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use BadMethodCallException;
use TheCodingMachine\GraphQLite\Attributes\AttributeBag;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_map;
use function class_alias;
use function is_array;
use function sprintf;

/**
 * SourceFields are fields that are directly source from the base object into GraphQL.
 *
 * @final In GraphQLite 9 PHP refuses a class that extends it
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class SourceField implements SourceFieldInterface
{
    use ListsAttributes;

    private string $name;

    private string|null $outputType = null;

    private string|null $phpType = null;

    private string|null $description = null;

    private string|null $sourceName;

    private MiddlewareAnnotations $middlewareAnnotations;

    /** @var array<string, list<object>> */
    private array $parameterAttributes;

    /** @var array<string, ParameterAnnotations> */
    private array $parameterAnnotations;

    /**
     * @param mixed[] $attributes The attributes of the field, as a list of objects
     * @param array<MiddlewareAnnotationInterface|ParameterAnnotationInterface> $annotations Deprecated: use $attributes
     * and $parameterAttributes. Removed in GraphQLite 9.
     * @param array<string, list<object>> $parameterAttributes Key: the name of the parameter
     */
    public function __construct(array $attributes = [], string|null $name = null, string|null $outputType = null, string|null $phpType = null, string|null $description = null, string|null $sourceName = null, array $annotations = [], array $parameterAttributes = [])
    {
        $name = $name ?? $attributes['name'] ?? null;
        if ($name === null) {
            throw new BadMethodCallException('The #[SourceField] attribute must be passed a name. For instance: "#[SourceField(name: \'phone\')]"');
        }
        $this->name = $name;

        $this->outputType = $outputType ?? $attributes['outputType'] ?? null;
        $this->phpType = $phpType ?? $attributes['phpType'] ?? null;
        $this->description = $description ?? $attributes['description'] ?? null;
        $this->sourceName = $sourceName ?? $attributes['sourceName'] ?? null;

        if ($this->outputType && $this->phpType) {
            throw new BadMethodCallException('In a #[SourceField] attribute, you cannot use the outputType and the phpType at the same time. For instance: "#[SourceField(name: \'phone\', outputType: \'String!\')]" or "#[SourceField(name: \'phone\', phpType: \'string\')]"');
        }
        $holder = sprintf('#[SourceField(name: "%s")]', $this->name);
        $middlewareAnnotations = self::listedAttributes(
            $attributes,
            $holder,
            'Pass it as parameterAttributes: ["parameterName" => [...]].',
        );
        $parameterAnnotations = [];
        $annotations = $annotations ?: $attributes['annotations'] ?? [];
        if (! is_array($annotations)) {
            $annotations = [$annotations];
        }
        foreach ($annotations as $annotation) {
            if ($annotation instanceof MiddlewareAnnotationInterface) {
                $middlewareAnnotations[] = $annotation;
            } elseif ($annotation instanceof ParameterAnnotationInterface) {
                $parameterAnnotations[$annotation->getTarget()][] = $annotation;
            } else {
                throw new BadMethodCallException('The #[SourceField] attribute\'s "annotations" attribute must be passed an array of annotations implementing either MiddlewareAnnotationInterface or ParameterAnnotationInterface."');
            }
        }
        if ($annotations !== []) {
            Deprecation::once(sprintf(
                '#[SourceField(name: "%s", annotations: [...])] is deprecated and refused in GraphQLite 9. Pass field attributes '
                . 'as attributes: [...]%s.',
                $this->name,
                $parameterAnnotations === []
                    ? ''
                    : ' and parameter attributes as parameterAttributes: ["parameterName" => [...]]',
            ));
        }
        foreach ($parameterAttributes as $parameter => $attributesOfParameter) {
            $parameterAnnotations[$parameter] = [
                ...$parameterAnnotations[$parameter] ??
            [],
                ...self::expectObjects($attributesOfParameter, sprintf('The attributes of parameter "%s" in %s', $parameter, $holder)),
            ];
        }
        self::deprecateArrayArgument('SourceField', $this->name, $attributes);
        $this->middlewareAnnotations = new MiddlewareAnnotations($middlewareAnnotations);
        $this->parameterAttributes = $parameterAnnotations;
        $this->parameterAnnotations = array_map(static function (array $parameterAnnotationsForAttribute): ParameterAnnotations {
            return new ParameterAnnotations($parameterAnnotationsForAttribute);
        }, $parameterAnnotations);
    }

    /**
     * Returns the name of the GraphQL query/mutation/field.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Returns the GraphQL return type of the request (as a string).
     * The string is the GraphQL output type name.
     */
    public function getOutputType(): string|null
    {
        return $this->outputType;
    }

    public function getPhpType(): string|null
    {
        return $this->phpType;
    }

    /**
     * Returns the description of the GraphQL query/mutation/field.
     */
    public function getDescription(): string|null
    {
        return $this->description;
    }

    /**
     * Returns the property name in the source class
     */
    public function getSourceName(): string|null
    {
        return $this->sourceName;
    }

    public function getAttributes(): AttributeBag
    {
        return $this->middlewareAnnotations;
    }

    /** @return array<string, list<object>> Key: the name of the parameter */
    public function getParameterAttributes(): array
    {
        return $this->parameterAttributes;
    }

    /** @deprecated Use {@see getAttributes()}. Removed in GraphQLite 9. */
    public function getMiddlewareAnnotations(): MiddlewareAnnotations
    {
        return $this->middlewareAnnotations;
    }

    /**
     * @deprecated Use {@see getParameterAttributes()}. Removed in GraphQLite 9.
     *
     * @return array<string, ParameterAnnotations> Key: the name of the attribute
     */
    public function getParameterAnnotations(): array
    {
        return $this->parameterAnnotations;
    }

    public function shouldFetchFromMagicProperty(): bool
    {
        return false;
    }
}

class_alias(SourceField::class, 'TheCodingMachine\GraphQLite\Attributes\SourceField');
