<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Middlewares;

use ArrayObject;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use TheCodingMachine\GraphQLite\Attributes\AttributeBag;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\CallableResolver;
use TheCodingMachine\GraphQLite\Directives\DirectiveApplier;
use TheCodingMachine\GraphQLite\Directives\DirectiveAstBuilder;
use TheCodingMachine\GraphQLite\Directives\DirectiveRegistry;
use TheCodingMachine\GraphQLite\Directives\Discovery\DirectiveClassFinder;
use TheCodingMachine\GraphQLite\Discovery\Cache\HardClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\Middlewares\AccessMiddleware;
use TheCodingMachine\GraphQLite\Middlewares\AccessResolver;
use TheCodingMachine\GraphQLite\Middlewares\ServiceResolver;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\Security\AccessCheck;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TypeError;

use function array_map;

final class AccessMiddlewareTest extends TestCase
{
    /** PHP calls back from array_map() as from a file without strict_types, which the file of a directive may be. */
    public function testAResolverSetByAMiddlewareChecksItsArgumentsStrictly(): void
    {
        $resolver = static fn (object|null $source, int $count): int => $count;
        $originalResolver = new ServiceResolver([new ArrayObject(), 'count']);
        $attributes = new AttributeBag([new Logged()]);
        $middleware = $this->createMiddleware();
        $fields = [
            $middleware->processField(new QueryFieldDescriptor('count', Type::int(), $resolver, $originalResolver, attributes: $attributes)),
            $middleware->processInputField(new InputFieldDescriptor('count', Type::int(), $resolver, $originalResolver, attributes: $attributes)),
        ];

        foreach ($fields as $field) {
            $guardedResolver = $field?->getResolver();
            $this->assertInstanceOf(AccessResolver::class, $guardedResolver);
            $this->assertSame([3], array_map($guardedResolver->getResolver(), [null], [3]));

            try {
                array_map($guardedResolver->getResolver(), [null], ['3']);
                $this->fail('The string was converted to an integer');
            } catch (TypeError $e) {
                $this->assertStringContainsString('must be of type int, string given', $e->getMessage());
            }
        }
    }

    private function createMiddleware(): AccessMiddleware
    {
        $registry = new DirectiveRegistry(new DirectiveClassFinder(
            new StaticClassFinder([]),
            new HardClassFinderComputedCache(new Psr16Cache(new ArrayAdapter())),
        ));

        return new AccessMiddleware(
            new AccessCheck(new ExpressionLanguage(), new VoidAuthenticationService(), new VoidAuthorizationService(), new CallableResolver(new AutowiringContainer())),
            new DirectiveApplier($registry, new DirectiveAstBuilder($registry)),
        );
    }
}
