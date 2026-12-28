---
id: migrating
title: Migrating
sidebar_label: Migrating
---

## Migrating from v8 to v9

GraphQLite 9 is not released yet. This section lists what it changes, so that you can prepare on 8.6.

1. Require `^8.6` and [clear the notices](#seeing-every-notice). Then read the rows of the tables below that are marked `tag`,
   `new` or `none`: no notice tells you about those. Change [the names of the attributes](#the-attributes-namespace) everywhere
   too, also where no notice points at one.
2. Run `composer update webonyx/graphql-php` while you are still on version 8. GraphQLite 9 requires `^15.52.1`.
3. Save the schema that [`print-schema.php`](#seeing-every-notice) prints: `php print-schema.php > schema-8.graphql`.
4. List the [`Impl` types that leave the schema](#impl-types-that-leave-the-schema), and check that no client names one.
5. Require `^9.0` and change what the tables mark with "In 9".
6. Clear the GraphQLite cache and print the schema again: `php print-schema.php > schema-9.graphql`. Compare the two files,
   and check every difference. Nothing else shows you that a field documented as `Closure(): Item` is no longer nullable.
7. Generate the types of your clients again.

A package that supports both versions requires `^8.6 || ^9.0`.

### The Attributes namespace

The attributes move from `TheCodingMachine\GraphQLite\Annotations` to `TheCodingMachine\GraphQLite\Attributes`. Both names work on
8.6, where they are the same class. GraphQLite 9 has only the new names, so change them while you are on 8.6.

8.6 raises a notice when it reads an attribute with an old name: once for each name, with the first place it was found, so search
your code for the others. An old name in a type hint, a `catch`, an `extends`, a `getAttributes()` call or the list of a
`#[SourceField]` raises none. Neither does an attribute that GraphQLite has no use for where it stands, such as `#[Logged]` on a
method that is not a field.

PHP skips an attribute whose class does not exist, so in 9 an old `#[Security]` would be skipped without an error, and its field
left open. GraphQLite 9 therefore throws `OldAttributeNameException` when a class, method, property, parameter or enum case that it
reads has an attribute with an old name, whether it has a use for that attribute or not. In the other places an old name fails in
9 with "Class not found" (an `extends`, `new Annotations\Logged()` in the list of a `#[SourceField]`, `getAttributes()` with
`IS_INSTANCEOF`, `AttributeReader`), or it fails without a word: a `catch`, an `instanceof` and a `getAttributes()` call without
`IS_INSTANCEOF` match nothing, and a type hint accepts nothing.

:::caution

First look for code of your own that reads GraphQLite's attributes, such as `$method->getAttributes(Mutation::class)`. PHP
compares the name as it is written, so on 8.6 this finds nothing where the attribute was written under the other name. If the answer
decides about access, a request can get through. Change it to one of these, which find both names and subclasses:

```php
$method->getAttributes(Mutation::class, ReflectionAttribute::IS_INSTANCEOF);

AttributeReader::first($method, Mutation::class);
```

:::

Then change all files at once:

```bash
grep -rl 'TheCodingMachine\\GraphQLite\\Annotations' src tests \
    | xargs perl -pi -e 's/TheCodingMachine\\GraphQLite\\Annotations(?!\s*[;,]|\\(MiddlewareAnnotation|ParameterAnnotation|SourceFieldInterface|TypeInterface|Exceptions\\Incompatible))/TheCodingMachine\\GraphQLite\\Attributes/g'
```

- The command leaves an import of the namespace without an alias, `use TheCodingMachine\GraphQLite\Annotations;`. Change it to
  `use TheCodingMachine\GraphQLite\Attributes as Annotations;`, or change the import and every `Annotations\...` in the file
  together. On 8.6 PHP ignores an attribute whose class does not exist, so a field that keeps `#[Annotations\Logged]` below a
  changed import loses its check without an error. GraphQLite 9 refuses that attribute too.
- The command leaves out the interfaces and classes that have no name in the new namespace. The table for extension authors says
  what replaces them. If one of them is in a grouped `use`, split that line first. In a file whose import you changed to
  `Attributes as Annotations`, import them from the old namespace by their own name.
- Two exceptions also have a new short name, which you change by hand: `TooManyAnnotationsException` becomes
  `TooManyAttributesException`, and `MissingAnnotationException` becomes `MissingAttributeException`. The command gives the first
  one its new namespace only, and a `catch` of a name that does not exist never matches, so search for both names.
- Names in strings with doubled backslashes are not found.
- Names below an import of a parent namespace are not found either: `use TheCodingMachine\GraphQLite\{Annotations\Query};`, or
  `#[G\Annotations\Query]` after `use TheCodingMachine\GraphQLite as G;`. Search for `Annotations` afterwards and change those
  by hand.
- On 8.6, after preloading with `opcache_compile_file()`, `instanceof`, type hints and `catch` only know the new names once a
  `SchemaFactory` was constructed.

### Impl types that leave the schema

For an interface with a `#[Type]`, GraphQLite 8 always generates an object type, such as `PictureImpl` for `Picture`. GraphQLite 9
does so only when no class with a type implements the interface. A client query with `... on PictureImpl` then fails. This lists the
types that leave the schema:

```php
use TheCodingMachine\GraphQLite\Types\ObjectFromInterfaceType;

foreach ($schema->getTypeMap() as $type) {
    if (! $type instanceof ObjectFromInterfaceType) {
        continue;
    }

    // Another interface below this one has an Impl type of its own, which does not count
    foreach ($schema->getPossibleTypes($type->getInterfaces()[0]) as $possibleType) {
        if (! $possibleType instanceof ObjectFromInterfaceType) {
            echo $type->name, "\n";
            break;
        }
    }
}
```

### Reading the tables

The "8.6" column says how 8.6 treats the old form:

- `notice`: it raises a notice.
- `tag`: the code is tagged `@deprecated`, or its docblock says what changes.
- `new`: it raises no notice, but the new form works from 8.6 on.
- `fixed`: 8.6 already behaves like GraphQLite 9.
- `none`: only this guide mentions it.

A form in the "After" column works on 8.6 as well, unless the row says "In 9".

### Applications: attributes, SchemaFactory and the schema

| 8.6 | Before | After |
|---|---|---|
| notice | `$factory->addControllerNamespace('App')` | `$factory->addNamespace('App')` |
| notice | `$factory->addTypeNamespace('App')` | `$factory->addNamespace('App')` |
| notice | `$factory->setGlobTTL(null)`, `setGlobTTL(2)` | `$factory->prodMode()`, `$factory->devMode()` |
| notice | `#[Input(update: true)]` | A separate `#[Input]` class with <code>public string&#124;Undefined $title = Undefined::VALUE</code>. Apply only what is not `Undefined`. Don't use plain defaults: they are published and overwrite stored data. `update: false` raises a notice too; remove it. |
| notice | An enum without `#[EnumValue]` exposes every case | `#[EnumValue]` on every case to expose |
| none | A PHP enum with no GraphQLite attribute is found by its short name, as by `__type(name: "Department")` or the type of a query variable, ahead of a type of that name | In 9 only an enum with `#[Type]` or a case with `#[EnumValue]` is found by name |
| none | Two enums have one GraphQL name, and a lookup by name finds the last one | In 9 looking up that name throws `DuplicateMappingException` when both have `#[Type]` or a case with `#[EnumValue]`. Name one of them: `#[Type(name: 'LeaseStatus')]`. |
| none | The class scans are cached under the keys of 8.6 | In 9 under new ones. Nothing in your code; the first request scans again. |
| notice | `#[Field(prefetchMethod: 'prefetchTags')] getTags($tags)` | `#[Field] getTags(#[Prefetch('prefetchTags')] $tags)`, with `prefetchTags()` public, and static unless the container has its class; or `#[Prefetch([TagLoader::class, 'prefetchTags'])]` |
| tag | `#[Field([], 'title', null, null, 'PostInput')]` | `#[Field(name: 'title', for: 'PostInput')]`. If you only drop the `[]`, the value of `for` becomes the description in 9, without an error. |
| notice | `new BasicAutoWiringContainer(...)`, `new LazyContainer([...])`, `new EmptyContainer()` | Any PSR-11 container, such as `new Picotainer([...])` |
| notice | `#[Query] #[Logged] #[HideIfUnauthorized]` | `#[Query] #[Logged]`, which answers with an error instead; or a field middleware that returns `null`. In 9 the attribute does not exist. PHP skips it without an error, so the field and its input types are listed in the schema for everybody, and `#[Logged]`, `#[Right]` or `#[Security]` still refuses the request. In the list of a `#[SourceField]` it fails with "Class not found". |
| notice | `#[Logged] class OrderType` (ignored) | `#[Logged]` on each method and property. Check these fields: they were never protected. `#[Right]` and `#[Security]` alike. For subclasses of the three, [not every one is reported](#subclasses-of-the-attributes). |
| notice | A directive on a `#[Type]` interface (ignored) | Remove it, or put it on the classes that implement the interface. [Not every one is reported](#subclasses-of-the-attributes). |
| notice | `#[SourceField(name: 'total')]` that finds a private `total()` | Make the method public, or name a public one with `sourceName:` |
| none | `#[SourceField(name: 'total', description: ' Total ')]` publishes the spaces around the text | In 9 they are trimmed, as for `#[Field]` |
| notice | `$config->setContext(new Context())` | `$config->setContext(static fn () => new Context())`. When you call webonyx yourself, pass a new object for each operation. An application that runs one parsed document again and again with a shared context gets no notice, and needs the same change. |
| new | `$builder->getConfig()->getContext()` is a `Context` | It is a closure: on 8.6 after `createMiddleware()`, in 9 from the start. Set your own: `setContext(static fn () => new AppContext())` |
| none | A failing prefetch method runs again with an empty list, and an object listed twice is passed to it twice | In 9 it runs once and gets each object once. Key its result by object or id, not by position. |
| notice | `#[ExtendType(name: 'PorpaginasResult_Item')]` | A class of your own with `#[Type]` that wraps the `Result` |
| none | A class with only `#[Input]` used as an output type: `MissingAnnotationException` | In 9 `CannotMapTypeException`. Add `#[Type]` to the class. A class with `#[Input]` and only a `#[Type(name: 'X', default: false)]` fails in the same way, where 8.x publishes `X`: remove `default: false`, or set `outputType: 'X!'` on the field. |
| none | `... on PictureImpl { url }` | `url` on the interface, or `... on UnitPicture`. [List the types that go](#impl-types-that-leave-the-schema), and generate client types again. |
| notice | An object without `#[Type]` returned for such an interface resolves to the `Impl` type | Add `#[Type]` to its class |
| notice | `#[ExtendType(name: 'ContactOther')]` on a `default: false` type also extends `Contact` | In 9 it extends `ContactOther` only. Declare the fields on the class with `#[Type(class: Contact::class, name: 'ContactOther', default: false)]`, and on an `#[ExtendType(class: Contact::class)]` class too if `Contact` needs them. There is no notice when the fields also reach the type of a mapped child class. If one of the fields replaces a field of `Contact` to guard it with `#[Logged]`, `#[Right]` or `#[Security]`, that guard no longer reaches `Contact`: put it on the field of `Contact` too. |
| none | `#[ExtendType(class: Contact::class)]` and `#[ExtendType(name: 'Contact')]` add the same field, and the class found first wins | In 9 the one with `class:` wins, and a `#[Logged]`, `#[Right]` or `#[Security]` on the other one is lost. Keep the field in one class, with its guard. |
| new | `@return Closure(): Item` publishes `Item` | In 9 it publishes `Item!`. Write `Closure(): ?Item` where null is possible. |
| notice | <code>@return Feed&#124;Item</code>, with an iterable `Feed`, publishes `Feed!`; so does <code>Feed&#124;false</code> | In 9 a union of both, or an error when `Feed` has a mapped child class; <code>Feed&#124;false</code> is an error. Return one type or null, or set `outputType: 'Feed!'`. A native `?Feed` with <code>@return Feed&lt;Item&gt;&#124;null</code> is an error too: set `outputType: 'Feed'`, or write <code>@return Item[]&#124;null</code>. |
| none | <code>@return Page&#124;LastPage</code>, with a child class `LastPage` that has no type, publishes `UnionPagePage`, a union with one type twice | In 9 `Page!`. The old schema did not pass `assertValid()`. |
| notice | `@return Page<Item>` publishes `[Item!]!` for a class that is not iterable | In 9 `Page!`. For a list, set `outputType: '[Item!]!'`, or write `Item[]` and make the native return type `iterable` or `array`. |
| notice | <code>@param Items&#124;Item $items</code>, with an iterable `Items` | `Items`, or <code>Items&#124;Item[]</code>. The native type and the docblock are read together: with a native <code>Items&#124;array</code>, write `@param Items $items`. Write a native <code>iterable&#124;null</code> as `?iterable`, because PHP reads the first as a union with `Traversable`. |
| none | The texts of `CannotMapTypeException` for closures and iterables | In 9 other texts; match on the class |
| none | webonyx/graphql-php `^15.38.3` | In 9 `^15.52.1`. Run `composer update webonyx/graphql-php` before you upgrade. |
| none | PHP 8.2 | In 9 PHP 8.3 or later. 8.6 runs on PHP 8.2 to 8.5, so upgrade PHP first. |
| fixed | After `$schema->assertValid()` an input setter runs twice | Once |
| fixed | A second `createSchema()` on one factory reuses the type mappers that its type mapper factories made for the first | Each schema gets new ones. An instance passed to `addTypeMapper()` is still shared, so use `addTypeMapperFactory()` when you build more than one schema. |
| none | The `$config` passed to `setSchemaConfig()` is filled and shared | In 9 it is copied. Use `$schema->getConfig()`. |
| notice | `new SchemaFactory($cache, $container, $classBoundCache)`, `setClassBoundCache()` | `new SchemaFactory($cache, $container)` with `prodMode()` or `devMode()`, or a PSR-16 cache that wraps yours. Give the wrapper the same logic in `getMultiple()` and `setMultiple()` as in `get()` and `set()`: for its own entries 8.6 calls the single ones and 9 only the multiple ones, with a prefix before each key. The same goes for a wrapper you already have. With null there is no notice: remove the call and the named argument `classBoundCache:` as well. |
| none | Old cache entries | In 9 every key changes; clear the GraphQLite cache when you deploy. Persisted queries are not affected. |
| none | A cache backend that throws makes the request fail | In 9 the error is swallowed and requests become slow; monitor the cache |
| notice | `#[Type(class: Product::class, external: true)]` | `#[Type(class: Product::class)]`. With `external: false`, remove the class too: a type is external when it names a class. |
| none | An attribute whose parent class or interface is not installed is skipped on a public method that GraphQLite does not use, in a scanned class that is not a type and has no query, mutation or subscription. On a type or a controller it already makes the schema build fail. | In 9 it makes the schema build fail there too, except on a method that is not static in an interface or an abstract class. Install the package or remove the attribute. |
| notice | `new HideParameter(for: 'id')`, `#[UseInputType(for: '$id', ...)]` | Without `for:` when the attribute is on the parameter: `#[HideParameter] $id`. For a `#[SourceField]`, `parameterAttributes: ['id' => [new HideParameter()]]`. |
| notice | A parameter attribute of your own or of another package on a method, such as `#[Assertion(for: 'email', ...)]` | On the parameter. Left on the method, version 9 may ignore it and not validate. |
| none | `#[HideParameter]` on a method with parameters: PHP's `Error`. An attribute without an interface of GraphQLite that PHP allows on parameters but not on methods is ignored there. In the `attributes:` of a `#[SourceField]` or `#[MagicField]`, any attribute that PHP allows on parameters but not on methods is accepted, unless `ParameterAnnotationInterface` is the only interface of GraphQLite it implements. | In 9 all of these are refused when the schema is built. Put it on the parameter, or in `parameterAttributes:`. If a field middleware reads it, add `TARGET_METHOD` to it. |
| notice | `#[SourceField(name: 'x', annotations: [new Logged(), new HideParameter(for: 'id')])]` | `#[SourceField(name: 'x', attributes: [new Logged()], parameterAttributes: ['id' => [new HideParameter()]])]`. Name `attributes:`: in 9 the first argument is the name, and a name in `parameterAttributes:` that the method does not have is refused, also when it has no parameters. |
| notice | `#[SourceField(name: 'x', attributes: ['Logged'])]`: items that are not attributes of a field are ignored; `#[MagicField]` alike | `attributes: [new Logged()]`, without the rest. Check the field: what is ignored never protected it. |
| notice | `#[SourceField(['name' => 'x', 'right' => new Right('EDIT')])]`: keys that are not arguments are ignored, and the notice names the field and the keys; `#[MagicField]` alike | `#[SourceField(name: 'x', attributes: [new Right('EDIT')])]`. Check the field: it was never protected. |
| notice | `#[Query(['name' => 'products'])]`, and the array argument of the other attributes | `#[Query(name: 'products')]` |
| none | `#[Query([], 'products')]`, and an empty array as the first argument of any other attribute | `#[Query(name: 'products')]`: remove the `[]` and name the arguments after it |
| none | `#[Security(data: '...')]`, `#[Autowire(params: 'id')]` | `#[Security('...')]`, `#[Autowire('id')]`. Name the arguments after the expression: in 9 the second one is `failWith`, so `#[Security('...', null)]` answers null where it denied. |
| none | `default: null`, `useEnumValues: null` or `external: null` on `#[Type]`, `default: null` on `#[Factory]`, `update: null` on `#[Input]`, `prefetchMethod: null` on `#[Field]`, `annotations: []` on `#[SourceField]` and `#[MagicField]`, `for: null` on `#[Autowire]`, `#[HideParameter]` and `#[UseInputType]` | Leave the argument out. In 9 PHP refuses it. |
| notice | `#[FailWith(['value' => null])]` | `#[FailWith(value: null)]` or `#[FailWith(null)]`. In 9 the array itself is the answer, without an error. |
| none | `#[FailWith(values: null)]` | `#[FailWith(value: null)]` or `#[FailWith(null)]` |
| none | `#[FailWith('a', 'b')]` answers `'b'` | `#[FailWith(value: 'b')]`. In 9 the second argument is ignored and the answer is `'a'`. |
| notice | `#[Factory(['name' => 'X'])]` | `#[Factory(name: 'X', default: false)]`. Without `default: false` it becomes the default factory of its class. |
| notice | `#[MagicField(name: 'x', phpType: 'int', annotations: [...])]` | `attributes: [...]`. **Requires `^8.6`: version 8.5 ignores it and the field is public.** |
| notice | `use TheCodingMachine\GraphQLite\Annotations\Query;` | `use TheCodingMachine\GraphQLite\Attributes\Query;`. In 9 the old name does not exist, and [an attribute written with it is refused](#the-attributes-namespace). |
| none | Error messages that say "annotation" or `@Type` | In 9 "attribute" and `#[Type]`; match on the exception class |
| none | `$method->getAttributes(Mutation::class)` | `$method->getAttributes(Mutation::class, ReflectionAttribute::IS_INSTANCEOF)` or `AttributeReader::first($method, Mutation::class)`. [Change it before the imports](#the-attributes-namespace). |

### Extension authors: middlewares, mappers, directives, own attributes

| 8.6 | Before | After |
|---|---|---|
| tag | `throw new FailedAssertionException()` | An exception of your own |
| tag | A type-hint on `InputTypeProperty` | `InputTypeParameter`, its parent |
| notice | `$inputTypeProperty->getPropertyName()` | `$refProperty->getName()` of the property you mapped |
| notice | `$prefetchBuffer->purgeResult($source)` | Remove the call, and use a new context for each operation |
| notice | `new InputField(..., $additionalConfig, true)` | `InputField::fromFieldDescriptor($descriptor->withUndefinedWhenOmitted(true))`. An `astNode` goes on the built field. In 9 `new InputField($descriptor)`. |
| notice | `ReflectionInterfaceUtils::getDirectlyImplementedInterfaces($class)` | Copy the method |
| notice | `IncompatibleAnnotationsException::middlewareAnnotationsUnsupported()` | An exception of your own |
| none | `InvalidParameterException::parameterNotFound()` | An exception of your own |
| notice | `TypeMismatchRuntimeException::unexpectedNullValue()` without a type | Pass the expected type: `unexpectedNullValue($type)` |
| notice | `$location->isTypeSystem()` | On 8.6 `! $location->isExecutable()`. In 9 remove the check: `isExecutable()` is gone too, and every location left in the enum is a type system one. |
| tag | `$input->isUpdate()` | Look at the types of the fields |
| tag | `$descriptor->isUpdate()`, and positional arguments after the fifth of `new QueryFieldDescriptor()` and `new InputFieldDescriptor()` | Remove the call; pass the arguments after `$parameters` by name. In 9 `getDefaultValue()` is null for a setter: to publish a default for one, call `withDefaultValue()` as well as `withHasDefaultValue(true)`. |
| notice | `$descriptor->withIsUpdate(true)` | `$descriptor->withHasDefaultValue(false)` |
| tag | `$inputTypeGenerator->mapInput($class, $name, $description, false)`, `$fieldsBuilder->getInputFields($class, $name, false)` | In 9 without the last argument. Never pass it by name. |
| tag | `mapInputProperty($property, $doc, null, 'String', null, true)` | `mapInputProperty($property, $doc, inputTypeName: 'String', hasDefaultValue: true)`. `hasDefaultValue: true` keeps the null default that `$isNullable` gave; leave it out for a property whose type contains `Undefined`. |
| notice | `$descriptor->withAddedDescriptionLines('Cost: 5')` | `$descriptor->withAddedDescriptionItem('Cost: 5')`, which adds a list marker |
| tag | `$field->getPrefetchMethod()` | Read `#[Prefetch]` from the parameters of the method |
| tag | `InvalidPrefetchMethodRuntimeException::methodNotFound()` | `fromInvalidCallable()`, or an exception of your own |
| tag | `catch (Containers\NotFoundException)` | `catch (Psr\Container\NotFoundExceptionInterface)` |
| tag | `catch (IncompatibleAnnotationsException)` | Remove it |
| notice | <code>process(QueryFieldDescriptor $d, FieldHandlerInterface $h): FieldDefinition&#124;null</code> | <code>processField(QueryFieldDescriptor $field): QueryFieldDescriptor&#124;null</code>. [One class can have both](field-middlewares.md#supporting-graphqlite-9). |
| notice | <code>process(InputFieldDescriptor $d, InputFieldHandlerInterface $h): InputField&#124;null</code> | <code>processInputField(InputFieldDescriptor $field): InputFieldDescriptor&#124;null</code>. One class can have both. |
| none | `$built->complexityFn = $fn;`, `$built->astNode = $node;` | In 9 `$field->withComplexity($fn)`, `$field->withAstNode($node)`. `visible` and `argsMapper` have no replacement. |
| notice | `return new FieldDefinition([...]);` in a middleware or directive | `return $field->withType($type)->withResolver($resolver);` from `processField()`. In 9 the middlewares after yours always run. |
| tag | `applyToField($descriptor, $next)`, `applyToObjectType($descriptor, $next)` | In 9 <code>applyToField(QueryFieldDescriptor $field): QueryFieldDescriptor&#124;null</code> and `applyToObjectType(MutableObjectType $type, ReflectionClass $class): MutableObjectType`; the hooks for input alike. One class cannot support both versions, so your package needs a release for 9. |
| none | `#[Cost]` wins over the complexity of a directive, and what directives change after `$next` applies in reverse order | In 9 the directive wins, and directives apply in the order written. Swap two that change the same thing. |
| tag | `$descriptor->isInjectSource()`, `withInjectSource()` and the argument `injectSource:` | In 9 `$resolver->passesSource()` on a `ServiceResolver`; to set it, pass `new ServiceResolver($callable, passesSource: true)` as the original resolver. To read it on both, with `$resolver = $descriptor->getOriginalResolver()`: `method_exists($descriptor, 'isInjectSource') ? $descriptor->isInjectSource() : $resolver instanceof ServiceResolver && $resolver->passesSource()` |
| none | A resolver wrapper on a field of an `#[ExtendType]` class gets the source twice: `fn ($source, $sourceAgain, $name)` | In 9 once: `fn ($source, $name)`. For both, with `$parameters = $descriptor->getParameters()`: `fn ($source, ...$arguments)` where the values are `count($arguments) > count($parameters) ? array_slice($arguments, 1) : $arguments` |
| none | `$resolver->executionSource($source)` is the type class for those fields | In 9 it is the source. Use `$resolver->callable()[0]` for the instance. |
| tag | `QueryField::fromFieldDescriptor($d)`, `InputField::fromFieldDescriptor($d)` | A middleware returns the descriptor. Elsewhere, in 9 `new QueryField($d)`, `new InputField($d)`. |
| tag | `$descriptor->isForConstructorHydration()`, `withForConstructorHydration()` and the argument `forConstructorHydration:` | `$descriptor->getOriginalResolver() instanceof SourceConstructorParameterResolver`. In 9 pass that resolver as the original one. |
| tag | `$descriptor->with(name: 'x', type: $type)` | `$descriptor->withName('x')->withType($type)` |
| tag | `use Cloneable;` (`Utils\Cloneable`) in your own class | Copy its `with()` method into your class, or write `with*()` methods of your own |
| none | The text of the error for a missing argument in a nested factory | In 9 it also names the field the factory is used in; match on the class |
| new | `class AppContext implements ContextInterface` | `class AppContext`: any object, new for each operation |
| none | A hand-built type class that overrides `assertValid()`, `toString()` and the like | In 9 the schema holds a copy of the type. Use its config, or override `getFields()`, `getInterfaces()` or `isTypeOf()`. |
| none | `$inputType->hasField('b')` and `findField('b')` don't see a field added by `#[Decorate]` | In 9 they do, and throw before the type is frozen |
| none | The `argsMapper` of a hand-built `ObjectType` given to `StaticTypeMapper` is never called | In 9 it is called, as webonyx documents. Remove it if the resolvers expect the raw arguments. |
| none | `canMapClassToType()` next to a `mapClassToType()` that throws | In 9 only <code>mapClassToType(string $className): MutableInterface&#124;null</code>, with null for "not mine"; the methods for inputs and names alike. Your package needs a release for 9. |
| notice | A type mapper that answers `true` from `canExtendTypeForClass()`, `canExtendTypeForName()` or `canDecorateInputTypeForName()` | Add `TypeExtenderInterface` to its `implements` list, and let `extendTypeForClass()`, `extendTypeForName()` and `decorateInputTypeForName()` return early when nothing applies. In 9 delete the three `can*()` methods, and all six if the mapper extends nothing. |
| none | `extendTypeForName()` of your type mapper is not called for the default type of a class | In 9 it is. Return early for the names you do not extend, and check the access rules of the fields it adds. |
| tag | `mapClassToType(User::class, null)` | In 9 `mapClassToType(User::class)`. An implementation for both declares <code>OutputType&#124;null $subType = null</code>. Use a root type mapper when you need the item type. |
| notice | A type mapper that answers for a class missing from `getSupportedClasses()` | List the class, or make the mapper a `RootTypeMapperInterface` added with `addRootTypeMapperFactory()`, which returns a plain `ObjectType`, or a `MutableObjectType` after `freeze()`. There is no notice for a subclass of a listed class: in 9 it gets the type of its closest listed parent. List it when it has a type of its own. With hand-built types the parent type then gets an interface, so both types need `'interfaces' => fn () => $recursiveTypeMapper->findInterfaces($class)` in their config, each with its own class; without it the query fails with `Runtime Object type "HM" is not a possible type for "HMInterface"`, in 8.5 as well. Leave it out when it shares the type of its parent, because listing it then fails with `DuplicateMappingException`. There is no notice either for a class that does not exist. |
| tag | `throw CannotMapTypeException::createForExtendType(...)`, `createForExtendName(...)`, `createForDecorateName(...)` | Return without doing anything |
| none | `$recursiveTypeMapper->mapClassToType(Picture::class, null)` returns `PictureImpl` | In 9 it returns the interface type. To resolve a value: `mapClassToObjectType($value::class, $interfaceType)` |
| notice | `$recursiveTypeMapper->canMapNameToType($name)` | Call `mapNameToType()` and catch `TypeNotFoundException` |
| notice | `$recursiveTypeMapper->canMapClassToInputType($class)` | Call `mapClassToInputType()` and catch `CannotMapTypeExceptionInterface` |
| tag | `$recursiveTypeMapper->canMapClassToType($class)` | `$recursiveTypeMapper->findClosestMatchingParent($class) !== null` |
| tag | `$recursiveTypeMapper->getGeneratedObjectTypeFromInterfaceType($type)` | In 9 `mapClassToObjectType()` |
| tag | `$type instanceof TypeAnnotatedObjectType` | `$type instanceof MutableObjectType && $type->getMappedClassName() !== null`; interfaces alike. This is also true for a hand-built type that is mapped to a class. |
| tag | `$this->finalFields` in a subclass of `MutableInputObjectType` | `$this->getFields()` |
| none | `public const STATUS_PENDING = 'open';` in a subclass of `MutableInputObjectType` or a class that implements `MutableInterface`; `STATUS_FROZEN` alike | `public const string STATUS_PENDING = 'open';`, on PHP 8.3 or later. In 9 PHP refuses the class without the type. |
| none | `$type->getFieldNames()` lists added fields that are not visible | In 9 it leaves them out. Use `array_keys($type->getFields())`. |
| notice | `getQueries()`, `getMutations()` and `getSubscriptions()` in a query provider | `getFields(Operation $operation): array` with a `match`. On 8.6 keep the three methods in the same class and let them call it. Move overrides too: version 9 never calls the old ones. In a subclass of `AggregateControllerQueryProvider` you can override `getFields()` alone and call `parent::getFields($operation)`. |
| notice | `class MyProvider extends AggregateQueryProvider` | Implement `QueryProviderInterface` and wrap an `AggregateQueryProvider` |
| none | `findQuery($name)`, `findMutation($name)` and `findSubscription($name)` of the unstable `LazyQueryProviderInterface` | In 9 `findField(Operation $operation, string $name)`, which returns null only when `getFields()` has no field of that name. On 8.6 null can also mean that the provider cannot tell. |
| new | `$fieldsBuilder->getQueries($controller)` | `$fieldsBuilder->getOperations($controller, Operation::Query)`. Move an override in a subclass of `FieldsBuilder` to `getOperations()` too: 9 never calls the old methods, so a field that an override removes becomes public. |
| notice | `return ['total' => ['type' => ..., 'resolve' => ...]];` in a query provider | `return [new FieldDefinition(['name' => 'total', 'type' => ..., 'resolve' => ...])];` |
| notice | One field name in two query providers, where the array key decides which one is used | In 9 the last provider wins. Index the lists by field name. There is no notice when an equal key hides a field of another name, such as a renamed controller field; check for that yourself. |
| notice | A controller with only subclasses of `#[Query]`, `#[Mutation]` or `#[Subscription]` is skipped | In 9 it is published. Check its access rules first. [Not every one is reported](#subclasses-of-the-attributes). |
| notice | `create(RootTypeMapperInterface $next, RootTypeMapperFactoryContext $context)` | <code>RootTypeMapperFactoryContext&#124;FactoryContext $context</code> for both, `FactoryContext $context` in 9. See [custom types](custom-types.mdx#registering-a-custom-scalar-type-advanced). |
| new | `$context->getRecursiveTypeMapper()` and the other getters | `$context->recursiveTypeMapper` |
| notice | `$context->getClassBoundCache()` | `$context->cache` |
| notice | `$context->getCache()->set('App\Type:1', ...)` | Non-empty string keys without `{}()/\@:`. An integer or empty key raises no notice. What `hash()` of your own `ClassFinder` returns may not contain those characters either, also without a notice. |
| new | `$reader->getTypeAnnotation($class)` | `AttributeReader::first($class, Type::class)`, or `all()` |
| notice | `$context->getAnnotationReader()` | `AttributeReader`, which is static |
| tag | `getOutputTypeName(string $typeClassName, TypeInterface $type)` | <code>Type&#124;TypeInterface $type</code> for both, `Type $type` in 9 |
| tag | `$type->getClass()`, `$type->setClass(...)`, `$input->getClass()` | `$type->isSelfType() ? $refClass->getName() : $type->getClass()`. An input is always the class it is on, and a naming strategy uses `$typeClassName`. |
| notice | `class ApiType extends Type` used as `#[ApiType]` (ignored). The same for `#[ExtendType]`, `#[Factory]` and `#[Decorate]`. | In 9 it is read, and its types are published. Compare the printed schema, or stop extending the attribute. [Not every one is reported](#subclasses-of-the-attributes). There is no notice either when `#[Type]` stands on the class as well; 9 then reads the one written first. |
| notice | A subclass of `#[UseInputType]` that names a non-null type on a setter parameter with a default: the field is optional | In 9 the field is required. Name the type without `!`. [Not every one is reported](#subclasses-of-the-attributes). |
| none | `new Type(class: 'Missing')` throws `ClassNotFoundException` | In 9 the class scan throws it. Check `class_exists()` yourself. Its three factory methods are removed. |
| new | `class Audit implements MiddlewareAnnotationInterface` | `class Audit`, read with `getAttributes()`. A parameter attribute also drops `getTarget()` and `TARGET_METHOD`. |
| new | `$annotations->getAnnotationsByType(X::class)`, `getAnnotationByType(X::class)` | `$attributes->all(X::class)`, `$attributes->get(X::class)`. `getAllAnnotations()` and `merge()` are removed; build a bag with `new AttributeBag([...])`. |
| new | `$descriptor->getMiddlewareAnnotations()` | `$descriptor->getAttributes()`. `withMiddlewareAnnotations()` and the constructor argument `middlewareAnnotations:` are `withAttributes()` and `attributes:`, in 9 only. |
| new | `mapParameter(..., ParameterAnnotations $annotations, $next)` | `mapParameter(..., AttributeBag $attributes, $next)`, with `use TheCodingMachine\GraphQLite\Attributes\AttributeBag;` |
| none | A wrong argument in an attribute that nobody reads makes the schema build fail | In 9 the attribute is never built. Register the middleware that reads it, or build it in a test. |
| notice | `$attributes->all('Optional\Package\X')` answers `[]` when the class does not exist. `getAnnotationsByType()` does too, without a notice. It also answers `[]`, without a notice, for a class of your own whose parent class or interface is not installed. | `class_exists(X::class) ? $attributes->all(X::class) : []`. In 9 both throw. For a class whose parent may be missing, check the parent, because `class_exists(X::class)` throws as well. |
| tag | `class MyBag extends AttributeBag` | In 9 `AttributeBag` is final. Keep a bag in a property of your class. |
| none | `serialize($attributes)`, for a bag that reads the attributes of an element, loses those without an interface of GraphQLite | In 9 it throws. Serialize what you read from the attributes instead. |
| none | `catch (BadMethodCallException)` for an attribute without its name or value | In 9 `catch (ArgumentCountError)` |
| notice | `class Dynamic implements SourceFieldInterface` | Return or extend `SourceField`, documented as `@return SourceField[]` |
| new | `$sourceField->getMiddlewareAnnotations()`, `getParameterAnnotations()` | `getAttributes()`, `getParameterAttributes()`, which gives a plain list of objects for each parameter name. In 9 `MagicField` extends `SourceField`, so test for `MagicField` first. |
| notice | `new DirectiveDefinition(name: 'internal', locations: [DirectiveLocation::OBJECT])` | `new DirectiveDefinition(name: 'internal')`; pass `description:` and `builtIn:` by name |
| none | `$definition->locations` lists where a directive goes | Empty on 8.6 when `locations:` is left out, as for `#[OneOf]` and `#[Deprecated]`, and removed in 9. Look at the interfaces the directive class implements, or read `$schema->getDirective('oneOf')->locations` for what is published. |
| tag | `implements DirectiveInterface` | `implements TypeSystemDirective`, or one of its children |
| tag | `DirectiveLocation::QUERY`, `$location->isExecutable()` | `GraphQL\Language\DirectiveLocation::QUERY` of webonyx. In 9 remove the call to `isExecutable()`: no location left in the enum is executable. |
| none | The locations of a directive print in the order written | In 9 they print in a fixed order, as they do on 8.6 without `locations:`. Print stored schemas again. |
| none | A directive whose `#[Attribute]` targets do not cover its locations is refused when the schema is built | In 9 PHP refuses it where it is used; nothing to change |
| none | `$attribute::class` and `$reflectionClass->getName()` give the name in `Annotations` | In 9 the name in `Attributes`. Use `instanceof` or `is_a()`, or compare with `Query::class` after you changed the imports. |
| new | `MissingAnnotationException`, `Annotations\TooManyAnnotationsException` | `MissingAttributeException`, `Attributes\TooManyAttributesException`. In 9 the old names do not exist, and a `catch` of one never matches. |

### Hand wiring: building the services without SchemaFactory

Using `SchemaFactory` avoids every row of this table that is about a constructor.

| 8.6 | Before | After |
|---|---|---|
| tag | `new TypeGenerator($reader, $naming, $registry, $container, $mapper, $fieldsBuilder)` | `SchemaFactory`, or every argument |
| tag | `new InputTypeGenerator($inputTypeUtils, $fieldsBuilder)` | `SchemaFactory`, or every argument; the validator may be null |
| tag | `new EnumTypeMapper(...)` without its last three arguments | `SchemaFactory`, or every argument |
| tag | `new FieldsBuilder(...)` without its last two arguments | `SchemaFactory`, or add `new DescriptionResolver(true), new FieldAccessorPrefixes()`. In 9 the two pipes before them are arrays of middlewares, and yours alone are not enough: without GraphQLite's own after them, `#[Logged]`, `#[Right]` and `#[Security]` are not checked, and no error says so. `SchemaFactory` adds them; give it yours with `addFieldMiddleware()` and `addInputFieldMiddleware()`. |
| tag | `new TypeHandler(...)` without its last argument | Add `new DescriptionResolver(true)` |
| notice | `$directiveRegistry->hasAny()` | `$directiveRegistry->webonyxDirectives() !== []` |
| notice | `new RecursiveTypeMapper(..., ttl: 2)` | Without it; set the lifetime on the cache |
| tag | `new InputType($class, $name, $description, false, $fieldsBuilder)` | In 9 `new InputType($class, $name, $description, $fieldsBuilder)` |
| tag | `$pipe->pipe(new SecurityFieldMiddleware(...))`, `AuthorizationFieldMiddleware` and the versions for input | `$factory->setAuthenticationService(...)`, `$factory->setAuthorizationService(...)` |
| tag | `new FieldMiddlewarePipe()` and the other pipes, handlers and `Directive*Middleware` classes | `$factory->addFieldMiddleware($mine)`, `$factory->addInputFieldMiddleware($mine)` |
| notice | One of GraphQLite's own middlewares or pipes passed to `addFieldMiddleware()` or `addInputFieldMiddleware()` | Remove the call; `SchemaFactory` already adds GraphQLite's own. Add the middlewares you put in a pipe one by one. |
| tag | `new SourceParameter()`, `QueryField::paramsToArguments()`, `ResolveUtils::assertInnerInputType()` | In 9 `new ServiceResolver($callable, passesSource: true)`, `ResolveUtils::resolveParameters()`, and nothing |
| tag | The last argument of `new ResolvableMutableInputObjectType()` | Set `astNode` and `extensionASTNodes` on the built type; override `parseValue()` in a subclass. In 9 the argument is ignored without an error. |
| none | `new InputTypeParameter('arg', $type, 'Text', false, null, false, $argumentResolver)` | In 9 without the last `false` |
| tag | `$typeHandler->mapPropertyType($property, $doc, false)` | In 9 `mapPropertyType($property, $doc)`; `mapInputProperty()` for inputs |
| tag | `$context->getPrefetchBuffer($parameter)->register(...)` | `#[Prefetch]`; the buffer becomes internal |
| tag | `$context->reset()` | Use a new context for each operation |
| none | `parent::__construct()` in a subclass of `Context` | In 9 remove the call: `Context` has no constructor, and PHP fails with "Cannot call constructor". |
| none | Added fields print before those of a hand-built type | In 9 after them. Print sorted, or update the stored schema. |
| notice | A field is added twice to a hand-built type, and the last one wins | In 9 the first one wins. Keep the field in one `#[ExtendType]` class, the one with `#[Logged]`, `#[Right]` or `#[Security]` if only one has it, and register that class once: not scanned and also passed to a `StaticClassListTypeMapperFactory`. |
| tag | `new Mappers\PorpaginasTypeMapper($mapper)` | `SchemaFactory`, or in 9 `new Mappers\Root\PorpaginasTypeMapper($next, $mapper, $typeRegistry)` above `BaseTypeMapper` |
| notice | <code>@return HandBuilt&#124;Item[]</code>, with a hand-built type for an iterable class, publishes `[Item!]!` | In 9 `HandBuilt!`. For a list, set `outputType: '[Item!]!'`, or `'[Item!]'` where null is possible. `HandBuilt<Item>` works too, unless the native return type is nullable. |
| tag | `new MappedClass()` | Remove it |
| tag | `new ClosureTypeMapper(...)`, `VoidTypeMapper`, `UndefinedTypeMapper` | In 9 `new NullableTypeMapperAdapter($next)`, which also has `containsUndefined()` and `replaceUndefinedWith()` |
| tag | `new IteratorTypeMapper(...)` | In 9 `CompoundTypeMapper` does its work |
| tag | `$cache->registerAnnotations($class, $annotations)` | In 9 `fromAttributes()`; both cache classes are internal |
| none | `new GlobControllerQueryProvider($fieldsBuilder, $container, $annotationReader, $finder, $cache)` | In 9 without `$annotationReader` |
| none | `new FactoryContext(...)` by position | `SchemaFactory`, or in 9 named arguments, with `rootTypeMapper` and `inputTypeUtils` added, and `annotationReader` and `classBoundCache` removed |
| tag | `new SnapshotClassBoundCache($cache, ...)`, `implements ClassBoundCache` | In 9 `new ClassBoundCache($cache, new ModificationTimes())`, or `null` for no file checks. It is a final class there. |
| tag | `new NamespacedCache($cache)` | `new Psr16Cache(new Psr16Adapter($cache, 'your-prefix'))` of symfony/cache |
| tag | `FilesSnapshot::alwaysUnchanged()` | In 9 `new ClassBoundCache($cache, null)` |
| new | `FilesSnapshot::for($files)`, `FilesSnapshot::forClass($class)`, `$snapshot->changed()`, `new SnapshotClassFinderComputedCache($cache)` | Pass a `ModificationTimes` as the last argument, new for each schema build: `forClass($class, false, $times)`. It is optional on 8.6. In 9 it is required, and so is the second argument of `forClass()`. |
| none | `new FieldsBuilder($annotationReader, ...)` and seven other constructors | `SchemaFactory` needs no change. By hand, leave the reader out in 9. |
| tag | `InvalidDirectiveException::phpTargetMissingForLocation()`, `interfaceWithoutMatchingLocation()`, `locationWithoutMatchingInterface()`, `noLocations()` and `unsupportedLocations()` | An exception of your own. In 9 `notUsableAtLocation()` and `locationsOutsideBuiltIn()` take the names of locations, such as `'OBJECT'`. |
| tag | `$directiveRegistry->objectTypeDirectives($class)` and the three lookups for inputs, enums and enum values | In 9 `$directiveRegistry->directivesOn($class, ObjectTypeDirective::class)` |

## Migrating from v8.5 to v8.6

Most applications need no change. Check these points first if you have a custom scalar, a field middleware that hides or renames
fields, one schema that serves many requests, or types whose classes extend each other: no notice tells you about them.

### Custom scalars are parsed once

GraphQLite 8.5 called `parseValue()` a second time on a value that was already parsed. 8.6 passes the parsed value to your method
as it is.

- If the `parseLiteral()` of your scalar returns the raw string, return `$this->parseValue($valueNode->value)` instead. Otherwise
  a value written in the query reaches your method unconverted and unchecked. See
  [what your scalar's parse methods must return](custom-types.mdx#what-your-scalars-parse-methods-must-return).
- Declare a PHP default as the value your method expects. With `#[UseInputType('Float!')] mixed $x = 1`, an omitted argument is
  now the integer 1, where it was a float.
- A class that extends `DateTimeType` and overrides `parseLiteral()` must declare the return type `DateTimeImmutable`. Otherwise PHP
  refuses to load the class.
- An invalid `DateTime` is answered with a message, such as `DateTime cannot represent "not a date"`, instead of "Internal server
  error".

### A request builds only what it uses

- An error in one controller or type only fails introspection and the requests that use it.
  [Call `$schema->assertValid()`](internals.md#checking-the-whole-schema) in your tests or in your deployment to find it.
- A field middleware sees a query, mutation or subscription when a request uses it, no longer all of them on every request, and
  can see one twice. See [hidden fields](field-middlewares.md#descriptions-and-hidden-fields).
- If a middleware renames such a field to the name another one declares, a request for that name now runs the field that declares
  it, without the `#[Logged]`, `#[Right]` or `#[Security]` of the renamed one. In 8.5 the last one declared won. Your middleware must
  return `null` for the field you want to replace.
- If requests share one `Schema`, call `$schema->getTypeMap()` when the worker starts. Otherwise the first request that uses a query,
  mutation or subscription decides for all later ones whether it is hidden.
- A request that names an unknown type builds the whole schema before it is answered. One that names a query, mutation or
  subscription that does not exist, or that a middleware renamed or hid, builds all of these. If something it builds has an
  error, the request reports that error.

### A type keeps the field that replaced an inherited one

A type whose class is two or more levels below the class that declares a field served that field as it is declared there, even
when a type extension or a class in between had replaced it. A field guarded by `#[Logged]`, `#[Right]` or `#[Security]` on the
replacement could be read through the child type without the guard. The same was true for input types. 8.6 serves the
replacement, with its guard. See [inheritance](inheritance-interfaces.mdx).

- The child type now has the type, the arguments and the description of the replacement. If that type differs from the one the
  field had, the printed schema changes, and an interface that declares the field with the old type no longer validates.
- If the replacement has no guard and the replaced field had one, the field is open on the child type, as it already was on its
  parent type.
- When a class and a class above it declare a `#[SourceField]` of the same name, the one of the lower class is used. 8.5 used the
  one of the class above.
- A method or property with `#[Field]` now wins over a `#[SourceField]` of the same name on a class above it. In 8.5 the source
  field won.
- A child input type takes the default value and the nullability of the input field that replaces its own. It keeps its own
  field when its constructor or its setter could not take the parent's.

### Smaller changes

- `#[SourceField]` and `#[MagicField]` apply the attributes in a plain list given as their first argument, such as
  `attributes: [new Logged()]`. 8.5 ignored the list and published the field without its guard. A list that starts with an
  attribute object and also holds something that is not an attribute of a field (`null`, a string, or a parameter attribute such as
  `HideParameter`) throws a `BadMethodCallException`.
- `KcsClassFinder` is final. Implement `ClassFinder`, or wrap a `KcsClassFinder`.
- In dev mode, changes are looked for once per `createSchema()`, so a process that serves many requests has to call it for each one.
  A namespace directory that PHP can't read is an error, where 8.5 skipped it. Fields and types can print in another order. See
  [dev mode and prod mode](other-frameworks.mdx#dev-mode-and-prod-mode).
- New methods can clash with those of a subclass, which PHP then refuses to load. The classes most likely to be extended got
  `findQuery()`, `findMutation()` and `findSubscription()` on `AggregateQueryProvider`; `getFields()` on `AggregateQueryProvider` and
  `AggregateControllerQueryProvider`; `getOperation()`, `getOperationNames()` and `getOperations()` on `FieldsBuilder`;
  `setMappedClassName()` on `MutableObjectType` and `MutableInterfaceType`; `savepoint()` on these two and on
  `MutableInputObjectType`; `getAttributes()` on `SourceField`, `MagicField` and the two field descriptors; `getParameterAttributes()`
  on `SourceField`; and `get()` and `all()` on `MiddlewareAnnotations` and `ParameterAnnotations`. Internal classes such as
  `RecursiveTypeMapper`, `TypeRegistry` and `AnnotationReader` have new methods too.

## Deprecated in 8.6

GraphQLite 8.6 prepares for GraphQLite 9, which is not released yet. It raises an `E_USER_DEPRECATED` notice where your code
does something that version 9 refuses or treats differently, and it already accepts most of version 9's new forms, so you can
move one change at a time. No notice changes your schema.
Each notice names the class, field or attribute it is about, and is raised once per process. One that names only an attribute is
raised once however many classes use it, so search your code for the others.

If your error handler turns `E_USER_DEPRECATED` into exceptions, it now does so for these notices too, and the request that
raises one fails. A process that keeps one `Schema` across requests should build a new `Schema` after such a failure.

### Seeing every notice

Some notices come only while GraphQLite scans your classes, so a warm cache hides them. Others come when a field or a type is
built, and a request builds only those it uses, so running your queries does not show them all. This script builds the whole schema
on an empty cache and writes the notices to the error output. The schema it prints is used
[when you upgrade to version 9](#migrating-from-v8-to-v9).

```php title="print-schema.php"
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

// Configure the factory as your application does, but with an empty cache
$factory = new SchemaFactory(new Psr16Cache(new ArrayAdapter()), $container);
$factory->addNamespace('App');

$schema = $factory->createSchema();
$schema->assertValid();

echo SchemaPrinter::doPrint($schema, ['sortTypes' => true, 'sortFields' => true]);
```

If your framework builds the `SchemaFactory` for you, clear the GraphQLite cache instead, turn on `E_USER_DEPRECATED`, and
call `$schema->assertValid()` on the schema it gives you.

Other notices come only while a query runs: when operations share a context, when an object without a `#[Type]`
is returned for an interface, and when your own code calls something that is removed. Your test suite finds those:

```console
$ vendor/bin/phpunit --display-deprecations
```

For this run, set `ignoreIndirectDeprecations="false"` on the `<source>` element of your `phpunit.xml`. GraphQLite raises the
notices from its own code, and the configuration that PHPUnit generates sets this option to `true`, which hides them.

Classes, methods and arguments that raise no notice are tagged `@deprecated`, or their docblock says what changes. PHPStan lists
the tagged ones when `phpstan/phpstan-deprecation-rules` is installed.

### Subclasses of the attributes

8.6 reports the use of a class that extends one of GraphQLite's attributes only when PHP has loaded that class already, so some
uses raise no notice. Search your code for classes that extend `Query`, `Mutation`, `Subscription`, `Type`, `ExtendType`,
`Factory`, `Decorate`, `UseInputType`, `Logged`, `Right` or `Security`, and look them up in
[the tables for version 9](#reading-the-tables). Look first for those
that extend `Query`, `Mutation` or `Subscription`: version 9 publishes operations that 8.6 leaves out. Directives on an interface
are reported in the same way.

### New forms that work in 8.6

- The attributes have a second name in the `TheCodingMachine\GraphQLite\Attributes` namespace, such as `Attributes\Query`. Both
  names are the same class, and GraphQLite 9 keeps only this one. [How to change them all at once](#the-attributes-namespace).
- `#[SourceField]` and `#[MagicField]` take their attributes in `attributes:`, and `#[SourceField]` takes those of a parameter in
  `parameterAttributes:`. See [external type declaration](external-type-declaration.mdx#authentication-and-authorization).
- Your own attributes need no GraphQLite interface when you read them with `getAttributes()` on a field descriptor, which
  returns an `AttributeBag`, or with `AttributeReader`. See [field middlewares](field-middlewares.md#attributes-parsing).
- A field middleware can have `processField()`, and an input field middleware `processInputField()`. See
  [supporting GraphQLite 9](field-middlewares.md#supporting-graphqlite-9).
- A query provider can have `getFields(Operation $operation)`, and a type mapper can implement `TypeExtenderInterface`.
- The factory contexts have public properties, such as `$context->recursiveTypeMapper`.
- [Any object can be the GraphQL context](other-frameworks.mdx#graphqlite-context), and the PSR-15 middleware builder creates a new
  one for each operation.
- A directive needs no `locations:`; they [follow from the interfaces](directives.md#locations-and-interfaces) of its class.
- `@return Closure(): ?Item` is accepted next to `Closure(): Item`.

:::caution

Require `^8.6` in your `composer.json` before you write `attributes:` on a `#[SourceField]` or `#[MagicField]`. GraphQLite 8.5
ignores the list without an error, so a field with `attributes: [new Logged()]` is public there.

:::

### Fixed in 8.6

A type that a request first loaded by name, through a fragment for instance, missed the fields that `#[ExtendType]` adds to a parent
class that has no `#[Type]`. When the extension redefined a field to guard it, the unguarded field was served. The type now has
the same fields however it is loaded. This does not cover a type that your own `TypeMapperInterface` builds without passing its PHP
class to `MutableObjectType` or `MutableInterfaceType`: pass the class. A field that extends an unmapped child class, or that a type
mapper adds through `extendTypeForName()` alone to a default type, can no longer be queried through a fragment.

A custom scalar whose `parseValue()` refuses a value it has already parsed now works. So does a query whose fragment on a union, or
on a type that GraphQLite generates for an interface, stands before the operation. `#[ExtendType(class: '\App\Product')]` works
with a leading backslash, as the array form did. Two more fixes are marked `fixed` in
[the tables for version 9](#reading-the-tables).

The first request after the upgrade scans your classes for controllers and `#[ExtendType]` once more, because the results have
new cache keys. In dev mode every scan runs once more. The upgrade itself does not require you to clear the cache.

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
  [`@HideIfUnauthorized` annotation](attributes-reference.md#hideifunauthorized)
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
