---
id: internals
title: Internals
sidebar_label: Internals
---

## Mapping types

The core of GraphQLite is its ability to map PHP types to GraphQL types. This mapping is performed by a series of
"type mappers".

GraphQLite contains 4 categories of type mappers:

- **Parameter mappers**
- **Root type mappers**
- **Recursive (class) type mappers**
- **(class) type mappers**

```mermaid
graph TD;
  classDef custom fill:#cfc,stroke:#7a7,stroke-width:2px,stroke-dasharray: 5, 5;
  subgraph RootTypeMapperInterface
    NullableTypeMapperAdapter-->CompoundTypeMapper
    CompoundTypeMapper-->YourCustomRootTypeMapper
    YourCustomRootTypeMapper-->EnumTypeMapper
    EnumTypeMapper-->PorpaginasTypeMapper
    PorpaginasTypeMapper-->BaseTypeMapper
    BaseTypeMapper-->FinalRootTypeMapper
  end
  subgraph RecursiveTypeMapperInterface
    BaseTypeMapper-->RecursiveTypeMapper
  end
  subgraph TypeMapperInterface
    RecursiveTypeMapper-->YourCustomTypeMapper
    YourCustomTypeMapper-->ClassFinderTypeMapper
  end
  class YourCustomRootTypeMapper,YourCustomTypeMapper custom;
```

## Root type mappers

(Classes implementing the [`RootTypeMapperInterface`](https://github.com/thecodingmachine/graphqlite/blob/master/src/Mappers/Root/RootTypeMapperInterface.php))

These type mappers are the first type mappers called.

They are responsible for:

- mapping scalar types (for instance mapping the "int" PHP type to GraphQL Integer type)
- detecting nullable/non-nullable types (for instance interpreting "?int" or "int|null")
- mapping list types (mapping a PHP array to a GraphQL list)
- mapping union types
- mapping enums
- mapping Porpaginas results

Root type mappers have access to the *context* of a type: they can access the PHP DocBlock and read attributes.
If you want to write a custom type mapper that needs access to attributes, it needs to be a "root type mapper".

GraphQLite provides these classes implementing `RootTypeMapperInterface`:

- `NullableTypeMapperAdapter`: makes GraphQL types non-nullable if the PHP type is non-nullable. Also maps `void` and the return type of a `Closure`, and reads `Undefined` as null in inputs
- `CompoundTypeMapper`: maps types with several members, which are union types or an iterable class with its items (for instance: `MyIterator|User[]`)
- `EnumTypeMapper`: maps PHP native enums to GraphQL enum types
- `PorpaginasTypeMapper`: maps a class implementing the Porpaginas `Result` interface to a [paginated type](pagination.mdx), unless the class has a type of its own
- `BaseTypeMapper`: maps scalar types and lists, including generic iterable classes such as `ArrayObject<int, User>`. Passes the control to the "recursive type mappers" if an object is encountered.
- `FinalRootTypeMapper`: the last type mapper of the chain, used to throw error if no other type mapper managed to handle the type.

Type mappers are organized in a chain; each type-mapper is responsible for calling the next type mapper.

```mermaid
graph TD;
  classDef custom fill:#cfc,stroke:#7a7,stroke-width:2px,stroke-dasharray: 5, 5;
  subgraph RootTypeMapperInterface
    NullableTypeMapperAdapter-->CompoundTypeMapper
    CompoundTypeMapper-->YourCustomRootTypeMapper
    YourCustomRootTypeMapper-->EnumTypeMapper
    EnumTypeMapper-->PorpaginasTypeMapper
    PorpaginasTypeMapper-->BaseTypeMapper
    BaseTypeMapper-->FinalRootTypeMapper
  end
  class YourCustomRootTypeMapper custom;
```

## Class type mappers

(Classes implementing the [`TypeMapperInterface`](https://github.com/thecodingmachine/graphqlite/blob/master/src/Mappers/TypeMapperInterface.php))

Class type mappers are mapping PHP classes to GraphQL types. They have four methods:

- `getSupportedClasses()`: the PHP classes that have an output type here. For output types, GraphQLite only looks up these
  classes, and gives any other class the type of its closest listed parent.
- `mapClassToType()`: the output type of a class
- `mapClassToInputType()`: the input type of a class
- `mapNameToType()`: the type with a given GraphQL name, output or input

The three `map*()` methods return `null` when the class or the name is not theirs, and the next type mapper is asked. The
first type found wins.

A type mapper that also adds fields to the types of other mappers, or decorates input types, implements
[`TypeExtenderInterface`](https://github.com/thecodingmachine/graphqlite/blob/master/src/Mappers/TypeExtenderInterface.php)
as well. All such type mappers are called for each type, and return without doing anything when nothing applies. A type mapper
that has a method of this interface without implementing it is refused with an `UncalledMethodException`.

Class type mappers do not know the item type of a class, such as `User` in `Connection|User[]` or in `Connection<User>`. Write a
root type mapper when you need it. It gets the class as `$type` and the item type as `$subType`, except for `Connection<User>` with
an iterable `Connection`: that arrives as the generic type itself.

GraphQLite provides 3 default implementations:

- `CompositeTypeMapper`: a type mapper that delegates mapping to other type mappers using the Composite Design Pattern.
- `ClassFinderTypeMapper`: scans the classes of your namespaces for the `#[Type]`, `#[ExtendType]`, `#[Input]`, `#[Factory]` and `#[Decorate]` attributes and maps those to GraphQL types
- `StaticTypeMapper`: maps classes to the [types you give it](custom-types.mdx#registering-a-custom-output-type-advanced).

### Registering a type mapper using the SchemaFactory

If you are using the `SchemaFactory` to bootstrap GraphQLite, you can register a type mapper using the `SchemaFactory::addTypeMapper` method.

## Recursive type mappers

(Classes implementing the [`RecursiveTypeMapperInterface`](https://github.com/thecodingmachine/graphqlite/blob/master/src/Mappers/RecursiveTypeMapperInterface.php))

There is only one implementation of the `RecursiveTypeMapperInterface`: the `RecursiveTypeMapper`.

Standard "class type mappers" are mapping a given PHP class to a GraphQL type. But they do not handle class hierarchies.
This is the role of the "recursive type mapper".

Imagine that class "B" extends class "A" and class "A" maps to GraphQL type "AType".

Since "B" *is a* "A", the "recursive type mapper" role is to make sure that "B" will also map to GraphQL type "AType".

- `mapClassToType()` returns the type of a class or of its nearest mapped parent, and the interface type for a PHP interface
- `mapClassToInterfaceOrType()` returns what a field publishes: the generated interface when a mapped class extends the class
- `mapClassToObjectType()` returns the object type that a value resolves to

The `RecursiveTypeMapper` also enforces a per-name identity invariant on the type registry: a given GraphQL type name must
resolve to a single type instance. In long-lived or coroutine runtimes (Swoole, RoadRunner, FrankenPHP) a concurrent
first-request build can violate it and surface the `Cached type in registry is not the type returned by type mapper.`
error — see [Troubleshooting](troubleshooting.md) for the cause and fix.

## Parameter mapper middlewares

"Parameter middlewares" are used to decide what argument should be injected into a parameter.

Let's have a look at a simple query:

```php
/**
 * @return Product[]
 */
#[Query]
public function products(ResolveInfo $info): array
```

As you may know, [the `ResolveInfo` object injected in this query comes from Webonyx/GraphQL-PHP library](query-plan.mdx).
GraphQLite knows that is must inject a `ResolveInfo` instance because it comes with a [`ResolveInfoParameterHandler`](https://github.com/thecodingmachine/graphqlite/blob/master/src/Mappers/Parameters/ResolveInfoParameterHandler.php) class
that implements the [`ParameterMiddlewareInterface`](https://github.com/thecodingmachine/graphqlite/blob/master/src/Mappers/Parameters/ParameterMiddlewareInterface.php)).

You can register your own parameter middlewares using the `SchemaFactory::addParameterMiddleware()` method.

<div class="alert alert--info">
  Use a parameter middleware if you want to inject an argument in a method and if this argument is not a GraphQL input type or if you want to alter the way input types are imported (for instance if you want to add a validation step)
</div>

## Root fields

Queries, mutations and subscriptions come from classes implementing the [`QueryProviderInterface`](https://github.com/thecodingmachine/graphqlite/blob/master/src/QueryProviderInterface.php).
Its `getFields(Operation $operation)` method returns the complete list of fields of one operation type, as `FieldDefinition`
objects. A field is known by its own name; the keys of the list are ignored.

GraphQLite 8 called `getQueries()`, `getMutations()` and `getSubscriptions()` instead. A subclass that adds or overrides one of them as
a public method, and inherits `getFields()`, is refused with an `UncalledMethodException`, unless the class with `getFields()` declares
that method abstract. The same goes for a subclass of `FieldsBuilder` that inherits `getOperations()`. If your own `getFields()` calls
such a method and subclasses override it, make it protected.

A provider that can build one field without the others also implements the [`LazyQueryProviderInterface`](https://github.com/thecodingmachine/graphqlite/blob/master/src/LazyQueryProviderInterface.php).
Its `findField(Operation $operation, string $name)` method returns the field, or null when `getFields()` has no field of that
name. The provider that scans your namespaces for controllers implements it: it caches which controller declares each field, so
a request only fetches the controllers, and only maps the types, of the fields it uses. The interface is unstable (see
[Semantic versioning](semver.md)).

When two providers have a field of the same name, the last one wins. A request therefore looks for a field from the last
provider to the first, and stops at the first one that has it. A provider that is not lazy builds its complete list once, the
first time it is asked.

### Checking the whole schema

Since a request only builds what it uses, some errors do not show up on every request:

- An error in one controller or type, such as a return type that cannot be mapped, a misplaced directive or a description
  declared twice, shows up when the field or the type is used.
- Two classes producing the same GraphQL type name are not reported by requests that only use other types, and usually
  not by those that use one of the two.

Introspection of all the types reports both. So does `$schema->assertValid()`: call it in your tests or in your deployment
to check the whole schema.

A request naming a type that does not exist, in a variable, a fragment or `__type(name:)`, builds the whole schema before it
is answered, because a union or a generated interface has no name to look up until something that uses it is built. It is
therefore slow on a large schema, and fails on an error such as the two above.
