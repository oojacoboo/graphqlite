---
id: field-middlewares
title: Adding custom attributes with Field middlewares
sidebar_label: Custom attributes
---

<small>Available in GraphQLite 4.0+</small>

Just like the `#[Logged]` or `#[Right]` attribute, you can develop your own attribute that extends/modifies the behaviour of a field/query/mutation.

<div class="alert alert--warning">
    If you want to create an attribute that targets a single argument (like <code>#[AutoWire]</code>), you should rather check the documentation about <a href="argument-resolving">custom argument resolving</a>
</div>

## Field middlewares

GraphQLite is based on the Webonyx/Graphql-PHP library. In Webonyx, fields are represented by the `FieldDefinition` class.
Before GraphQLite creates the `FieldDefinition` of your field, it passes a description of the field through a series of
"middlewares".

Each middleware is passed a `TheCodingMachine\GraphQLite\QueryFieldDescriptor` instance. This object contains all the
parameters used to initialize the field (like the return type, the list of arguments, the resolver to be used, etc...)

Each middleware returns the `QueryFieldDescriptor` to publish, or `null` to leave the field out of the schema.

```php
/**
 * Your middleware must implement this interface.
 */
interface FieldMiddlewareInterface
{
    public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor|null;
}
```

```php
class QueryFieldDescriptor extends FieldDescriptor
{
    // Inherited from FieldDescriptor
    public function getName(): string { /* ... */ }
    public function withName(string $name): static { /* ... */ }
    public function getParameters(): array { /* ... */ }
    public function withParameters(array $parameters): static { /* ... */ }
    public function getResolver(): callable { /* ... */ }
    public function withResolver(callable $resolver): static { /* ... */ }
    public function getDescription(): ?string { /* ... */ }
    public function withDescription(?string $description): static { /* ... */ }
    public function getDescriptionItems(): array { /* ... */ }
    public function withAddedDescriptionItem(string $item): static { /* ... */ }
    public function getAttributes(): AttributeBag { /* ... */ }

    // Its own
    public function getType(): OutputType&Type { /* ... */ }
    public function withType(OutputType&Type $type): static { /* ... */ }
    public function getOriginalResolver(): ResolverInterface { /* ... */ }
    public function getDeprecationReason(): ?string { /* ... */ }
    public function withDeprecationReason(?string $deprecationReason): static { /* ... */ }
    public function getComplexity(): ?Closure { /* ... */ }
    public function withComplexity(Closure $complexity): static { /* ... */ }
    public function getAstNode(): ?FieldDefinitionNode { /* ... */ }
    public function withAstNode(FieldDefinitionNode $astNode): static { /* ... */ }
}
```

The descriptor is immutable: the `with*()` methods return a changed copy, which your middleware must return.

GraphQLite builds the field from the descriptor that the last middleware returns, so everything about the field goes on the
descriptor: `withComplexity()` takes the function that computes its
[complexity](operation-complexity.md), and `withAstNode()` its AST node. The [directives](directives.md) of the field are added to
that node.

Your middlewares run in the order you register them, and before those of GraphQLite. When several of them wrap the resolver with
`withResolver()`, the first wrapper is the innermost: at request time the checks of `#[Logged]`, `#[Right]` and `#[Security]` run
first, then the wrapper of your last middleware, and the wrapper of your first middleware just before the resolver. The wrapper of a
[directive](directives.md#wrapping-a-field-resolver) runs after `#[Logged]` and `#[Right]` and before `#[Security]`.

A resolver is called with the source object (for a query, mutation or subscription the root value, usually `null`), followed by one
argument for each entry of `getParameters()`, in the same order. This also holds for a field of a class with `#[ExtendType]` or `#[Type(class: ...)]`: the
method takes the source as its first parameter, but `getParameters()` does not list it. To know whether a field has such a method,
call `passesSource()` on the original resolver when that is a `ServiceResolver`.

```php
$resolver = $field->getResolver();

return $field->withResolver(static function (object|null $source, mixed ...$arguments) use ($resolver): mixed {
    // ...

    return $resolver($source, ...$arguments);
});
```

### Supporting GraphQLite 8 and 9

In GraphQLite 8 a middleware has a `process()` method instead, which gets a handler and returns the built field. A package that
supports `^8.6 || ^9.0` can have both methods in one class. Put your code in `processField()`, and let `process()` call it:

```php
public function process(QueryFieldDescriptor $descriptor, FieldHandlerInterface $handler): FieldDefinition|null
{
    $field = $this->processField($descriptor);

    return $field === null ? null : $handler->handle($field);
}
```

Version 9 never calls `process()`, and the class loads without `FieldHandlerInterface`, which only GraphQLite 8 has. An input
field middleware does the same with `processInputField()` and `InputFieldHandlerInterface`. `withComplexity()` and `withAstNode()`
exist in version 9 only.

Anything that only `process()` does is lost in version 9, without an error: a check that it puts around the resolver of the built
field, or `visible = false`. Use `withResolver()` for the check, and return `null` to hide the field, both in `processField()`.

On a field of a class with `#[ExtendType]` or `#[Type(class: ...)]`, GraphQLite 8 passes the source to a resolver wrapper twice, so
its first argument is `$arguments[1]`. In version 9 it is `$arguments[0]`. To read an argument in both, count from the end:

```php
$resolver = $field->getResolver();
$parameters = $field->getParameters();

return $field->withResolver(static function (object|null $source, mixed ...$arguments) use ($resolver, $parameters): mixed {
    $argumentsByName = array_combine(
        array_keys($parameters),
        array_slice($arguments, count($arguments) - count($parameters)),
    );

    if (($argumentsByName['limit'] ?? 0) > 100) {
        throw new GraphQLException('The limit is 100 at most.');
    }

    return $resolver($source, ...$arguments);
});
```

### Descriptions and hidden fields

To publish metadata about a field (an access rule, a cost), add it with `withAddedDescriptionItem()` rather than
editing the description: items are listed after the description as a Markdown list (see
[Metadata items](descriptions.md#metadata-items)).

If you want the field to purely disappear, your middleware can return `null`, although this should be used with caution:
a field that was built is kept for the lifetime of the Schema instance. If you use a long-running server (like Laravel Octane, Swoole, RoadRunner etc)
and share the same Schema instance across requests, you will not be able to hide fields based on request data: once a request
has built a query, mutation or subscription, every later request can use it. Call `$schema->getTypeMap()` when the worker
starts to build all the fields before the first request.

A field that is left out does not bring back a field it replaces. If `User` extends `Contact` and declares `email` again, or a
[type extension](extend-type.mdx) of `User` does, and a middleware returns `null` for that `email`, then `User` and the types of the
classes below it have no `email`, unless one of those classes declares it again. `Contact` keeps its own `email`, and so does the
`ContactInterface` that `User` implements, which `$schema->assertValid()` reports as an error. Leave the field of `Contact` out as
well if the schema has to be valid. A type whose only field is left out has no fields, and a request that uses it fails.

Within one class, a middleware can give the name of a hidden field to another one: with `null` for `price` and
`withName('price')` for `priceV2`, the type has `priceV2` under the name `price`. Register a middleware that renames fields before
one that hides them. In the other order GraphQLite does not learn the new name of a hidden field, and a field that already has that
name stays in the schema, without the guard of the hidden one.

Middlewares run when a field is built. A query, mutation or subscription is built when a request uses it, so don't rely on
your middleware having seen the other ones. They are all built, and may go through the middlewares a second time, when
the complete list is needed: when introspection lists them, and when a request names a field or a type that GraphQLite does
not find. A field is looked up under the name it was declared with, so that includes fields a middleware renamed with
`withName()` or hid by returning `null`.

Renaming a query, mutation or subscription to the name another one declares does not reliably replace that other one: a request
using the name runs the field that declares it, without the guards of the renamed one (`#[Logged]`, `#[Right]`,
`#[Security]`). To replace it, your middleware must also return `null` for the field that declares the name.

## Attributes parsing

Take a look at the `QueryFieldDescriptor::getAttributes()`.

It returns an `AttributeBag` with the attributes applied to your field: those on the method or property, and those passed in the
"attributes" argument of a `#[SourceField]` or `#[MagicField]`. Ask it for an attribute by class: `get()` returns the attribute, or
`null` if the field doesn't have it, and `all()` returns a list, for an attribute that can be repeated. The class can be a parent class
or an interface of the attribute.

Let's imagine you want to add a `#[OnlyDebug]` attribute that displays a field/query/mutation only in debug mode (and
hides the field in production). That could be useful, right?

First, we have to define the attribute.

```php title="OnlyDebug.php"
namespace App\Annotations;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
class OnlyDebug
{
}
```

It's a regular PHP attribute; it doesn't have to implement or extend anything.

Now, we can write a middleware that will act upon this attribute.

```php
namespace App\Middlewares;

use App\Annotations\OnlyDebug;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

/**
 * Middleware in charge of hiding a field if it is annotated with #[OnlyDebug] and the DEBUG constant is not set
 */
class OnlyDebugFieldMiddleware implements FieldMiddlewareInterface
{
    public function processField(QueryFieldDescriptor $field): ?QueryFieldDescriptor
    {
        $onlyDebug = $field->getAttributes()->get(OnlyDebug::class);

        if ($onlyDebug !== null && !DEBUG) {
            // If the onlyDebug attribute is present, returns null.
            // Returning null will hide the field.
            return null;
        }

        // Otherwise, the field is published as it is.
        return $field;
    }
}
```

The final thing we have to do is to register the middleware. Assuming you are using the `SchemaFactory` to initialize
GraphQLite, you can register the field middleware using:

```php
$schemaFactory->addFieldMiddleware(new OnlyDebugFieldMiddleware());
```

Input fields work the same way, with an `InputFieldMiddlewareInterface` registered by `addInputFieldMiddleware()`. Its method is
`processInputField(InputFieldDescriptor $field): InputFieldDescriptor|null`. One class can implement both interfaces.

To read attributes outside a middleware, for instance from a class, use `AttributeReader`:

```php
use TheCodingMachine\GraphQLite\AttributeReader;

$onlyDebug = AttributeReader::first(new ReflectionMethod(ProductController::class, 'products'), OnlyDebug::class);
```

`AttributeReader::all()` returns every attribute of the class instead of the first one.
