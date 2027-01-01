---
id: migrating
title: Migrating
sidebar_label: Migrating
---

The newest version comes first. If you are on 8.5, start with [Migrating from v8.5 to v8.6](#migrating-from-v85-to-v86), then come
back to [version 9](#migrating-from-v8-to-v9). This page covers what most applications meet. The release notes in the
[changelog](changelog.mdx) list the changes of each released version one by one.

## Migrating from v8 to v9

Upgrade to 8.6 first. It accepts most of version 9's new forms and raises a deprecation notice for many of the old
ones, so you can change most of your code while everything still runs.

1. Require `^8.6` and check [what changed in 8.6](#migrating-from-v85-to-v86).
2. [Change the namespace of the attributes](#the-attributes-namespace) with one command.
3. [Clear the deprecation notices](#deprecation-notices) that are left.
4. While you are on 8.6, move to PHP 8.3 or later and run `composer update webonyx/graphql-php`. GraphQLite 9 requires PHP 8.3
   and webonyx/graphql-php `^15.52.1`.
5. Read [what no notice tells you](#what-no-notice-tells-you) and
   [which requests are answered differently](#requests-that-are-answered-differently).
6. Print your schema with [`print-schema.php`](#deprecation-notices): `php print-schema.php > schema-8.graphql`.
7. Require `^9.0`. If you wrote [directives or type mappers](#middlewares-type-mappers-and-directives), change them now, because
   their new form does not work on 8.6. When you deploy, clear the cache that you pass to `SchemaFactory`: version 9 uses new
   keys and never reads the old entries.
8. Run your tests and print the schema again: `php print-schema.php > schema-9.graphql`. Compare the two files and check every
   difference. The files do not show guards, so also query your guarded fields as a user who must be refused. Then generate the
   types of your clients again.

A package that supports both versions requires `^8.6 || ^9.0`.

### The Attributes namespace

The attributes move from `TheCodingMachine\GraphQLite\Annotations` to `TheCodingMachine\GraphQLite\Attributes`. On 8.6 both names
are the same class. GraphQLite 9 has only the new ones, so change them while you are on 8.6.

:::caution

If code of your own reads GraphQLite's attributes, such as `$method->getAttributes(Mutation::class)`, change that code first. On
8.6 this call misses an attribute that is written under the other name, and if an access check depends on the answer, a request
gets through. These find both names:

```php
$method->getAttributes(Mutation::class, ReflectionAttribute::IS_INSTANCEOF);

\TheCodingMachine\GraphQLite\AttributeReader::first($method, Mutation::class);
```

:::

Then change all files at once:

```bash
grep -rl 'TheCodingMachine\\GraphQLite\\Annotations' src tests \
    | xargs perl -pi -e 's/TheCodingMachine\\GraphQLite\\Annotations(?!\s*[;,]|\\(MiddlewareAnnotation|ParameterAnnotation|SourceFieldInterface|TypeInterface|Exceptions\\Incompatible))/TheCodingMachine\\GraphQLite\\Attributes/g'
```

Afterwards, search your code for `Annotation`. The command leaves a few forms for you to change by hand:

- An import of the whole namespace, `use TheCodingMachine\GraphQLite\Annotations;`. Change it to
  `use TheCodingMachine\GraphQLite\Attributes as Annotations;`, or change every `Annotations\...` in the file with it. On 8.6 PHP
  skips a `#[Annotations\Logged]` that is left below a changed import, without an error, and its field is open.
- Two exceptions whose short name changes as well: `TooManyAnnotationsException` becomes `TooManyAttributesException`, and
  `MissingAnnotationException` becomes `MissingAttributeException`. A `catch` of a name that does not exist never matches.
- Names in a grouped import such as `use TheCodingMachine\GraphQLite\{Annotations\Query};`, behind an alias of a parent namespace
  such as `#[G\Annotations\Query]`, and in strings with doubled backslashes.
- The interfaces and classes that have no new name, such as `MiddlewareAnnotationInterface`, `ParameterAnnotationInterface`,
  `MiddlewareAnnotations` and `ParameterAnnotations`. Version 9 removes them, and
  [your own attributes](#middlewares-type-mappers-and-directives) no longer need them. If one stands in a grouped import,
  split that line before you run the command.

PHP skips an attribute whose class does not exist. So that an old `#[Security]` is not skipped in silence, GraphQLite 9 throws
`OldAttributeNameException` when a class, method, property, parameter or enum case that it reads has an attribute with an old name.
Two leftovers are still skipped without an error:

- `#[HideIfUnauthorized]`, which 9 no longer has. Search for it and remove it.
- An attribute behind an alias that is no longer imported, such as `#[GQL\Logged]`. Its field is open, so search a file for the
  alias before you remove the import.

The attribute classes are final in version 9. A class of your own that extends one, such as `class AdminOnly extends Right`, stops
PHP with "Class AdminOnly cannot extend final class" where GraphQLite reads it. Use the attribute itself. For a guard you can also
write [an attribute of your own](field-middlewares.md) that a field middleware reads. 8.6 raises a notice for most of these
classes, but not for every subclass of `#[Factory]`, `#[Decorate]`, `#[Query]`, `#[Mutation]` or `#[Subscription]`, so search your
code for classes that extend an attribute.

### What no notice tells you

8.6 does not report these, or not every use of them, and version 9 raises no error for most of them:

- **`Impl` types leave the schema.** For an interface with a `#[Type]`, GraphQLite 8 always generates an object type, such as
  `PictureImpl` for `Picture`. Version 9 does so only when no class with a type implements the interface, and a client query with
  `... on PictureImpl` then fails. The comparison of the two printed schemas shows the types that go.
- **A field documented as `@return Closure(): Item` is no longer nullable.** Version 8 publishes `Item`, version 9 `Item!`. Write
  `Closure(): ?Item` where null is possible.
- **Positional arguments of an attribute can change their meaning.** In 9 the second argument of `#[Security]` is `failWith`,
  so `#[Security('...', null)]` answers null where it denied access. Pass every argument after the first by name.
- **Two `#[ExtendType]` classes cannot add the same field to a type.** Version 9 throws a `DuplicateMappingException` when the type
  is used. Keep the field in one class, with its guard, or in a [parent class of both](extend-type.mdx).
- **`#[ExtendType(name: 'ContactOther')]` extends only that type.** If `ContactOther` is a second type of the class `Contact`,
  GraphQLite 8 also gave the fields of the extension, with their guards, to the default type. In 9 the default type serves its own
  field of the same name, so put the `#[Logged]`, `#[Right]` or `#[Security]` on the field of `Contact` too.
- **A `#[SourceField]` skips a method that is not public.** With a private `card()`, `#[SourceField(name: 'card')]` publishes a
  public `getCard()` or `$card` instead. Make the method public.
- **A class that PHP cannot load is skipped.** If an `#[ExtendType]` class uses something that version 9 removed, such as the trait
  `TheCodingMachine\GraphQLite\Utils\Cloneable`, its fields and their guards are gone without an error. PHPStan finds such classes at
  any level.
- **Nothing calls `reset()` on your [context](other-frameworks.mdx#graphqlite-context).** Give each operation a new object with
  `$config->setContext(static fn () => new AppContext())`, or a long-running worker keeps the user of the previous request.
  `Context` is final, so remove `extends Context` from your class.
- **A prefetch method gets each object once.** GraphQLite 8 passed an object that is listed twice to it twice. Key its result by
  object or id, not by position. A prefetch method that fails is no longer run again with an empty list.

Comparing the two printed schemas shows you every type or field that 9 names or types differently.
For changes in behavior that no schema shows, read the rows marked `none` in the release notes of 9.0.0, in the
[changelog](changelog.mdx).

### Requests that are answered differently

- **HTTP.** Clients must send `Content-Type: application/json` with a `POST` request, or the PSR-15 middleware answers with status
  415. For file uploads, put the [upload middleware](file-uploads.mdx#if-you-are-using-a-psr-15-compatible-framework) before it.
- **Persisted queries.** [`useAutomaticPersistedQueries()`](automatic-persisted-queries.mdx#setup) finds a query only by its
  SHA-256 hash. If your clients send another name, set your own loader with `$builder->getConfig()->setPersistedQueryLoader()`.
- **Enums.** A field that returns a case without `#[EnumValue]` answers with an error. Add the attribute to every case that a field
  can return.
- **`#[OneOf]` inputs.** In `lookup: { sku: $sku }`, a `$sku` that is `null` or was not sent is refused.
- **Complexity.** The `limit` of a paginated result multiplies its cost: `items(limit: 100) { id name }` counts 300 points instead
  of 3. Check what you pass to `limitQueryComplexity()`. `items` without a limit still counts once, so
  [cap a result that can be large](operation-complexity.md#paginated-results).

### The most common changes

Each notice of 8.6 says what to write instead. These are the ones most applications see:

| Before | After |
|---|---|
| `$factory->addControllerNamespace('App')`, `addTypeNamespace('App')` | `$factory->addNamespace('App')` |
| `$factory->setGlobTTL(null)` | `$factory->prodMode()`. See [dev mode and prod mode](other-frameworks.mdx#dev-mode-and-prod-mode). |
| `$factory->setGlobTTL(2)` | `$factory->devMode()` |
| `new SchemaFactory($cache, $container, $classBoundCache)` | `new SchemaFactory($cache, $container)` with `prodMode()` or `devMode()` |
| `new BasicAutoWiringContainer(...)`, `new LazyContainer([...])`, `new EmptyContainer()` | Any PSR-11 container |
| `$config->setContext(new Context())` | `$config->setContext(static fn () => new Context())`, so that each operation gets a new context |
| `#[Query(['name' => 'products'])]`, and the array argument of the other attributes | `#[Query(name: 'products')]` |
| `#[Factory(['name' => 'X'])]` | `#[Factory(name: 'X', default: false)]`. Without `default: false` it becomes the default factory of its class. |
| `#[Field(prefetchMethod: 'prefetchTags')] getTags($tags)` | `#[Field] getTags(#[Prefetch('prefetchTags')] $tags)`, with `prefetchTags()` public, and static unless the container has its class. See [prefetching](prefetch-method.mdx). |
| `#[Input(update: true)]` | A separate `#[Input]` class with [optional fields](input-types.mdx#optional-input-fields) |
| An enum without `#[EnumValue]` exposes every case | `#[EnumValue]` on every case to expose |
| `#[Type(class: Product::class, external: true)]` | `#[Type(class: Product::class)]` |
| `#[SourceField(name: 'x', annotations: [new Logged()])]` | `#[SourceField(name: 'x', attributes: [new Logged()])]` |
| `new HideParameter(for: 'id')` in the list of a `#[SourceField]` | `parameterAttributes: ['id' => [new HideParameter()]]` |
| `#[HideParameter(for: 'id')] $id`, `#[UseInputType(for: '$id', ...)] $id` | Without `for:`, as in `#[HideParameter] $id` |
| `#[Logged]`, `#[Right]` or `#[Security]` on a class | On each method and property. On a class they never protected anything, so check these fields. |
| `#[HideIfUnauthorized]` | Remove it. The field is listed in the schema for everybody, and `#[Logged]`, `#[Right]` or `#[Security]` still refuses the request. To hide a field, use a [field middleware that returns `null`](field-middlewares.md#descriptions-and-hidden-fields). |

### Middlewares, type mappers and directives

Skip this section if you write no field middlewares, type mappers, directives, query providers or attributes of your own. Their
interfaces change. The main changes:

- **Field middlewares** have <code>processField(QueryFieldDescriptor $field): QueryFieldDescriptor&#124;null</code> in place of
  `process()`, and input field middlewares have `processInputField()`. They return the descriptor, and the middlewares after yours
  run unless you return `null`. Register one that renames fields before one that hides them, or
  [a field can lose its guard](field-middlewares.md#descriptions-and-hidden-fields).
  [One class can support both versions](field-middlewares.md#supporting-graphqlite-8-and-9).
- **Directives** that change a field, an input field or a type lose `$next`, as in
  <code>applyToField(QueryFieldDescriptor $field): QueryFieldDescriptor&#124;null</code>. One class cannot have both forms, so a
  package with such a directive needs a release for 9. Directives without these methods, and those for enums, work in both once
  you remove `locations:` from their `DirectiveDefinition`. A directive that wraps the resolver does not run for a user that
  `#[Logged]` or `#[Right]` refuses: see [the order at request time](directives.md#wrapping-a-field-resolver).
- **Type mappers** return null from `mapClassToType()` for a class that is not theirs, and the `can*()` methods go. A mapper that
  extends types implements `TypeExtenderInterface`. Any other is refused while it still has `extendTypeForClass()`,
  `extendTypeForName()` or `decorateInputTypeForName()`, so delete them, even if they are empty. This needs a release for 9 too.
- **Query providers** have `getFields(Operation $operation)` in place of `getQueries()`, `getMutations()` and `getSubscriptions()`.
  A subclass of `FieldsBuilder` has `getOperations()`.
- **Your own attributes** need no interface of GraphQLite. Read them with `$descriptor->getAttributes()`, which gives an
  `AttributeBag`, or with `AttributeReader`.
- **Your own parameter attributes** are only read on the parameter. Change them on 8.6, in this order. If the class changes first, a
  use that is left on the method is ignored: a validation stops, or an injected value becomes an argument that the client fills.
    1. Move every use to the parameter: `#[CurrentAccount(for: 'accountId')]` on the method becomes
       `#[CurrentAccount] int $accountId`. For a `#[SourceField]` it goes to `parameterAttributes: ['accountId' => [...]]`.
    2. Remove `ParameterAnnotationInterface`, `getTarget()` and `Attribute::TARGET_METHOD` from the class. Version 9 then refuses a
       use that is left on a method.

:::caution

Check these first, because each can open a field without an error:

- **A field middleware with both `process()` and `processField()`.** Version 9 never calls `process()`. Move a check that only
  `process()` adds to `processField()`, with `withResolver()`, and return `null` there to hide a field. The same goes for
  `processInputField()`.
- **A resolver wrapper that reads arguments by position.** On a field of a class with `#[ExtendType]` or `#[Type(class: ...)]`, the
  first argument moves from `$arguments[1]` to `$arguments[0]`.
  [Read the arguments by name](field-middlewares.md#supporting-graphqlite-8-and-9), which works on both versions.
- **A query provider that removes fields in `getQueries()`, `getMutations()` or `getSubscriptions()`.** Version 9 never calls these
  methods, and does not always refuse them. Remove the fields in `getFields()`, or in `getOperations()` of a subclass of
  `FieldsBuilder`.
- **A `FieldsBuilder` that you construct yourself.** It gets its middlewares as arrays in 9. With yours alone, `#[Logged]`,
  `#[Right]` and `#[Security]` are not checked. `SchemaFactory` adds GraphQLite's own: give it yours with `addFieldMiddleware()`
  and `addInputFieldMiddleware()`.

:::

The release notes of 9.0.0, in the [changelog](changelog.mdx), have the other methods, and a table for building the services
without `SchemaFactory`.

## Migrating from v8.5 to v8.6

Most applications need no change. Check these points, because no notice tells you about them:

- **Custom scalars are parsed once.** 8.5 called `parseValue()` a second time on a value that was already parsed. If the
  `parseLiteral()` of your scalar returns the raw string, return `$this->parseValue($valueNode->value)` instead, or a value written
  in the query reaches your method unchecked.
- **A request builds only what it uses.** Many errors in a controller or type, such as a return type that cannot be mapped, now
  only fail introspection and the requests that use it.
  [Call `$schema->assertValid()`](internals.md#checking-the-whole-schema) in your tests or when you deploy to find them.
- **Workers that keep one `Schema`** should call `$schema->getTypeMap()` when they start. Otherwise the first request that uses a
  query, mutation or subscription decides for all later ones whether a middleware hides it. In dev mode, call `createSchema()`
  for each request instead, because changes are only looked for then.
- **Field middlewares that hide or rename queries, mutations and subscriptions** see one when a request uses it, and can see it
  twice. If yours renames a field to the name of another one, a request for that name now runs the other one, without the
  `#[Logged]`, `#[Right]` or `#[Security]` of the renamed field. Return `null` for the other one as well. See
  [hidden fields](field-middlewares.md#descriptions-and-hidden-fields).
- **A type serves the field that replaced an inherited one**, with the guard of the replacement. 8.5 could serve the original on a
  type two or more levels below the class that declares it, or on any child type when it is a `#[SourceField]` or `#[MagicField]`.
  If only the original has a `#[Logged]`, `#[Right]` or `#[Security]`, the field is now open on that type, so check these fields.
  The printed schema of such a type can change.
- **`#[SourceField]` and `#[MagicField]` apply a list of attributes**, both as `attributes: [new Logged()]` and as a plain list in
  the first argument. 8.5 ignores the list without an error and publishes the field without its guard, so require `^8.6` before
  you write one. Always name `attributes:`, because version 9 refuses the plain list.
- **Subclasses of GraphQLite's own classes** can clash with methods that are new in 8.6, and `KcsClassFinder` can no longer be
  extended. The release notes of 8.6.0 list the methods.
- **An error handler that turns `E_USER_DEPRECATED` into exceptions** makes a request fail when it raises one of the new notices.
  A process that keeps one `Schema` across requests should build a new one after such a failure.

You do not have to clear the cache. The release notes of 8.6.0, in the [changelog](changelog.mdx), have the details of each
point, and what 8.6 fixes.

### Deprecation notices

GraphQLite 8.6 prepares for GraphQLite 9. It raises an `E_USER_DEPRECATED` notice where your code
does something that version 9 refuses or treats differently. A notice names the class, field or attribute it is about. Each one
is raised only once per process, so when you fix one, search your code for other uses of the same form. No notice changes your
schema.

A warm cache hides the notices that come while GraphQLite scans your classes, and a request only builds the fields it uses. This
script builds the whole schema on an empty cache, writes the notices to the error output and prints the schema:

```php title="print-schema.php"
<?php

use GraphQL\Utils\SchemaPrinter;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\SchemaFactory;

require __DIR__ . '/vendor/autoload.php';

error_reporting(E_ALL);
set_error_handler(static function (int $level, string $message): bool {
    fwrite(STDERR, $message . "\n");

    return true;
}, E_USER_DEPRECATED);

// Configure the factory as your application does, with its container, but with an empty cache
$factory = new SchemaFactory(new Psr16Cache(new ArrayAdapter()), $container);
$factory->addNamespace('App');

$schema = $factory->createSchema();
$schema->assertValid();

echo SchemaPrinter::doPrint($schema, ['sortTypes' => true, 'sortFields' => true]);
```

If your framework builds the `SchemaFactory` for you, clear the GraphQLite cache instead, turn on `E_USER_DEPRECATED`, and
call `$schema->assertValid()` on the schema it gives you.

A few notices come only while a query runs. Your test suite finds those:

```console
$ vendor/bin/phpunit --display-deprecations
```

For this run, set `ignoreIndirectDeprecations="false"` on the `<source>` element of your `phpunit.xml`, because GraphQLite raises
the notices from its own code.

Some old forms raise no notice but are tagged `@deprecated`. PHPStan lists their uses when `phpstan/phpstan-deprecation-rules` is
installed. Other changes have neither: see [what no notice tells you](#what-no-notice-tells-you).

## Migrating from v4.0 to v4.1

GraphQLite follows Semantic Versioning. GraphQLite 4.1 is backward compatible with GraphQLite 4.0. See
[semantic versioning](semver.md) for more details.

There is one exception though: the **ecodev/graphql-upload** package (used to get support for file uploads in GraphQL
input types) is now a "recommended" dependency only.
If you are using GraphQL file uploads, you need to add `ecodev/graphql-upload` to your `composer.json` by running this command:

```console
$ composer require ecodev/graphql-upload
```

## Migrating from v3.0 to v4.0

If you are a "regular" GraphQLite user, migration to v4 should be straightforward:

- Annotations are mostly untouched. The only annotation that is changed is the `#[SourceField]` annotation.
    - Check your code for every places where you use the `#[SourceField]` annotation:
    - The "id" attribute has been remove (`@SourceField(id=true)`). Instead, use `@SourceField(outputType="ID")`
    - The "logged", "right" and "failWith" attributes have been removed (`@SourceField(logged=true)`).
      Instead, use the annotations attribute with the same annotations you use for the `#[Field]` annotation:
      `@SourceField(annotations={@Logged, @FailWith(null)})`
    - If you use magic property and were creating a getter for every magic property (to put a `#[Field]` annotation on it),
      you can now replace this getter with a `#[MagicField]` annotation.
- In GraphQLite v3, the default was to hide a field from the schema if a user has no access to it.
  In GraphQLite v4, the default is to still show this field, but to throw an error if the user makes a query on it
  (this way, the schema is the same for all users). If you want the old mode, use the new
  `@HideIfUnauthorized` annotation
- If you are using the Symfony bundle, the Laravel package or the Universal module, you must also upgrade those to 4.0.
  These package will take care of the wiring for you. Apart for upgrading the packages, you have nothing to do.
- If you are relying on the `SchemaFactory` to bootstrap GraphQLite, you have nothing to do.

On the other hand, if you are a power user and if you are wiring GraphQLite services yourself (without using the
`SchemaFactory`) or if you implemented custom "TypeMappers", you will need to adapt your code:

- The `FieldsBuilderFactory` is gone. Directly instantiate `FieldsBuilder` in v4.
- The `CompositeTypeMapper` class has no more constructor arguments. Use the `addTypeMapper` method to register
  type mappers in it.
- The `FieldsBuilder` now accept an extra argument: the `RootTypeMapper` that you need to instantiate accordingly. Take
  a look at the `SchemaFactory` class for an example of proper configuration.
- The `HydratorInterface` and all implementations are gone. When returning an input object from a TypeMapper, the object
  must now implement the `ResolvableMutableInputInterface` (an input object type that contains its own resolver)

Note: we strongly recommend to use the Symfony bundle, the Laravel package, the Universal module or the SchemaManager
to bootstrap GraphQLite. Wiring directly GraphQLite classes (like the `FieldsBuilder`) into your container is not recommended,
as the signature of the constructor of those classes may vary from one minor release to another.
Use the `SchemaManager` instead.
