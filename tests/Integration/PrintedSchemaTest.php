<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\Utils\SchemaPrinter;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Security\AuthorizationServiceInterface;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;

/** The schema of Fixtures\Integration, as printed for a caller who may see every field. */
final class PrintedSchemaTest extends TestCase
{
    use CollectsDeprecations;

    #[TestWith([true])]
    #[TestWith([false])]
    public function testPrintedIntegrationSchemaIsUnchanged(bool $devMode): void
    {
        // The notices the fixtures raise are listed in NoDeprecationsTest.
        $this->collectDeprecations(function () use ($devMode): void {
            $schema = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
                ->devMode($devMode)
                ->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\Integration')
                ->setAuthenticationService(new class implements AuthenticationServiceInterface {
                    public function isLogged(): bool
                    {
                        return true;
                    }

                    public function getUser(): object|null
                    {
                        return new stdClass();
                    }
                })
                ->setAuthorizationService(new class implements AuthorizationServiceInterface {
                    public function isAllowed(string $right, mixed $subject = null): bool
                    {
                        return true;
                    }
                })
                ->createSchema();

            $this->assertStringEqualsFile(
                __DIR__ . '/../Fixtures/Integration.graphql',
                SchemaPrinter::doPrint($schema, ['sortTypes' => true, 'sortFields' => true]),
            );
        });
    }
}
