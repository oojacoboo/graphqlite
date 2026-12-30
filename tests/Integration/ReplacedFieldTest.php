<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\GraphQL;
use GraphQL\Type\Definition\FieldDefinition;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\InputField;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\Middlewares\FieldHandlerInterface;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldHandlerInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\QueryField;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;

use function array_map;
use function sort;
use function sprintf;

/** A field that a middleware or directive built itself is still published, with a notice wherever fields are built. */
final class ReplacedFieldTest extends TestCase
{
    use CollectsDeprecations;

    private const QUERY = '{
        shelf { property method sourced directive }
        describe(shelf: { inputProperty: "a", inputSetter: "b" })
    }';

    public function testFieldsBuiltByMiddlewares(): void
    {
        $this->assertReplaced(
            ['describe', 'directive', 'hidden', 'inputProperty', 'inputSetter', 'method', 'property', 'shelf', 'sourced'],
            new class implements FieldMiddlewareInterface {
                public function process(QueryFieldDescriptor $queryFieldDescriptor, FieldHandlerInterface $fieldHandler): FieldDefinition|null
                {
                    $field = $fieldHandler->handle($queryFieldDescriptor);

                    return $field instanceof QueryField ? QueryField::fromFieldDescriptor($queryFieldDescriptor) : $field;
                }

                public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor
                {
                    return $field;
                }
            },
            new class implements InputFieldMiddlewareInterface {
                public function process(InputFieldDescriptor $inputFieldDescriptor, InputFieldHandlerInterface $inputFieldHandler): InputField|null
                {
                    return InputField::fromFieldDescriptor($inputFieldDescriptor);
                }

                public function processInputField(InputFieldDescriptor $field): InputFieldDescriptor
                {
                    return $field;
                }
            },
        );
    }

    public function testFieldsBuiltByTheHandler(): void
    {
        // Only the directive builds a field; the middlewares change the descriptor, the built field, or leave a field out.
        $this->assertReplaced(
            ['directive'],
            new class implements FieldMiddlewareInterface {
                public function process(QueryFieldDescriptor $queryFieldDescriptor, FieldHandlerInterface $fieldHandler): FieldDefinition|null
                {
                    $field = $this->processField($queryFieldDescriptor);
                    $built = $field === null ? null : $fieldHandler->handle($field);
                    if ($built !== null) {
                        $built->complexityFn = static fn (): int => 1;
                    }

                    return $built;
                }

                public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor|null
                {
                    return $field->getName() === 'hidden'
                        ? null
                        : $field->withResolver($field->getResolver())->withDescription('Described');
                }
            },
            new class implements InputFieldMiddlewareInterface {
                public function process(InputFieldDescriptor $inputFieldDescriptor, InputFieldHandlerInterface $inputFieldHandler): InputField|null
                {
                    return $inputFieldHandler->handle($this->processInputField($inputFieldDescriptor));
                }

                public function processInputField(InputFieldDescriptor $field): InputFieldDescriptor
                {
                    return $field->withDescription('Described');
                }
            },
        );
    }

    /** @param list<string> $expected The names of the fields, in alphabetical order */
    private function assertReplaced(
        array $expected,
        FieldMiddlewareInterface $fieldMiddleware,
        InputFieldMiddlewareInterface $inputFieldMiddleware,
    ): void {
        $notices = $this->collectDeprecations(function () use ($fieldMiddleware, $inputFieldMiddleware): void {
            $schema = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
                ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\ReplacedField')
                ->addFieldMiddleware($fieldMiddleware)
                ->addInputFieldMiddleware($inputFieldMiddleware)
                ->createSchema();
            $schema->assertValid();

            $this->assertSame(
                [
                    'data' => [
                        'shelf' => ['property' => 'property', 'method' => 'method', 'sourced' => 'sourced', 'directive' => 'relabeled'],
                        'describe' => 'a b',
                    ],
                ],
                GraphQL::executeQuery($schema, self::QUERY)->toArray(),
            );
        });
        sort($notices);

        $this->assertSame(
            array_map(static fn (string $name): string => sprintf(
                'A middleware or directive replaced field "%s" with one it built itself, which GraphQLite 9 does not allow. Change the descriptor instead, with withType(), withResolver() and the other with*() methods.',
                $name,
            ), $expected),
            $notices,
        );
    }
}
