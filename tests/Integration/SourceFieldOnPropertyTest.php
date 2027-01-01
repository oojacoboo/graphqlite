<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\GraphQL;
use GraphQL\Utils\SchemaPrinter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;

/** @see https://github.com/thecodingmachine/graphqlite/issues/756 */
final class SourceFieldOnPropertyTest extends TestCase
{
    public function testThePropertyGivesTheTypeAndTheDescription(): void
    {
        $type = $this->createSchema()->getType('Product');

        $this->assertNotNull($type);
        $this->assertSame(
            <<<'GRAPHQL'
            type Product {
              "The name on the label"
              name: String!

              "Shown below the name"
              tags: [String!]!

              colors: [String!]!
              note: String
              title: String! @deprecated(reason: "Use name")
              cost: Float!

              "The code in the catalog"
              code: String!

              id: ID!
              day: String
              brand: String!
            }
            GRAPHQL,
            SchemaPrinter::printType($type),
        );
    }

    public function testTheValuesOfTheProperties(): void
    {
        $result = GraphQL::executeQuery($this->createSchema(), '{ product { name tags colors note title code id day brand } }');

        $this->assertSame(
            [
                'data' => [
                    'product' => [
                        'name' => 'Chair',
                        'tags' => ['wood', 'new'],
                        'colors' => ['red'],
                        'note' => null,
                        'title' => 'Old chair',
                        'code' => 'C-1',
                        'id' => '7',
                        'day' => 'Monday',
                        'brand' => 'Brand Oak',
                    ],
                ],
            ],
            $result->toArray(),
        );
    }

    public function testTheAttributesOfTheSourceFieldGuardIt(): void
    {
        $result = GraphQL::executeQuery($this->createSchema(), '{ product { name cost } }');

        $this->assertCount(1, $result->errors);
        $this->assertSame('You need to be logged to access this field', $result->errors[0]->getMessage());
        $this->assertSame(['product', 'cost'], $result->errors[0]->getPath());
        $this->assertNull($result->data);
    }

    private function createSchema(): Schema
    {
        return (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
            ->prodMode()
            ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\SourceFieldOnProperty')
            ->setAuthenticationService(new VoidAuthenticationService())
            ->setAuthorizationService(new VoidAuthorizationService())
            ->createSchema();
    }
}
