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
In order to create a `FieldDefinition` instance for your field, GraphQLite goes through a series of "middlewares".

![](/img/field_middleware.svg)

Each middleware is passed a `TheCodingMachine\GraphQLite\QueryFieldDescriptor` instance. This object contains all the
parameters used to initialize the field (like the return type, the list of arguments, the resolver to be used, etc...)

Each middleware must return a `GraphQL\Type\Definition\FieldDefinition` (the object representing a field in Webonyx/GraphQL-PHP).

```php
/**
 * Your middleware must implement this interface.
 */
interface FieldMiddlewareInterface
{
    public function process(QueryFieldDescriptor $queryFieldDescriptor, FieldHandlerInterface $fieldHandler): ?FieldDefinition;
}
```

```php
class QueryFieldDescriptor
{
    public function getName() { /* ... */ }
    public function withName(string $name): self  { /* ... */ }
    public function getType() { /* ... */ }
    public function withType($type): self  { /* ... */ }
    public function getParameters(): array  { /* ... */ }
    public function withParameters(array $parameters): self  { /* ... */ }
    public function getDescription(): ?string { /* ... */ }
    public function withDescription(?string $description): self { /* ... */ }
    public function getDescriptionItems(): array { /* ... */ }
    public function withAddedDescriptionItem(string $item): self { /* ... */ }
    public function getAttributes(): AttributeBag { /* ... */ }
    public function getOriginalResolver(): ResolverInterface { /* ... */ }
    public function getResolver(): callable { /* ... */ }
    public function withResolver(callable $resolver): self { /* ... */ }
}
```

The role of a middleware is to analyze the `QueryFieldDescriptor` and modify it, then to pass it to the handler, which
builds the field. Don't build the field yourself: GraphQLite 9 doesn't allow it, and 8.6 raises a deprecation notice when a
middleware returns another field than the handler gave it.

### Supporting GraphQLite 9

In GraphQLite 9 a middleware gets no handler. It has one method that takes the descriptor and returns it, or `null` to leave
the field out:

```php
public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor|null;
```

Put your code in that method now, and let `process()` call it. The same class then works in both versions. Since GraphQLite
8.6, `SchemaFactory::addFieldMiddleware()` raises a deprecation notice for a middleware without `processField()`.

```php
public function process(QueryFieldDescriptor $descriptor, FieldHandlerInterface $handler): FieldDefinition|null
{
    $field = $this->processField($descriptor);

    return $field === null ? null : $handler->handle($field);
}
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
use GraphQL\Type\Definition\FieldDefinition;
use TheCodingMachine\GraphQLite\Middlewares\FieldHandlerInterface;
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

    public function process(QueryFieldDescriptor $queryFieldDescriptor, FieldHandlerInterface $fieldHandler): ?FieldDefinition
    {
        $field = $this->processField($queryFieldDescriptor);

        return $field === null ? null : $fieldHandler->handle($field);
    }
}
```

The final thing we have to do is to register the middleware. Assuming you are using the `SchemaFactory` to initialize
GraphQLite, you can register the field middleware using:

```php
$schemaFactory->addFieldMiddleware(new OnlyDebugFieldMiddleware());
```

Input fields work the same way, with an `InputFieldMiddlewareInterface` registered by `addInputFieldMiddleware()` and
`InputFieldDescriptor::getAttributes()`. The method GraphQLite 9 calls is
`processInputField(InputFieldDescriptor $field): InputFieldDescriptor|null`.

To read attributes outside a middleware, for instance from a class, use `AttributeReader`:

```php
use TheCodingMachine\GraphQLite\AttributeReader;

$onlyDebug = AttributeReader::first(new ReflectionMethod(ProductController::class, 'products'), OnlyDebug::class);
```

`AttributeReader::all()` returns every attribute of the class instead of the first one.
