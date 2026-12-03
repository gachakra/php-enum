# EnumCollection

[Documentation index](../README.md) · [Main README](../../README.md)

Use `EnumCollection` when you want collection operations on an enum without modifying its definition. The default collection creates standard `EnumCase` wrappers; custom factories preserve the concrete wrapper type in PHPDoc-aware static analysis.

Continuing the [presentation example](../../README.md#1-presentation-and-context-specific-behavior), the same collections also support lookup, iteration and other collection operations:

```php
$statuses->names(); // ['Pending', 'Paid']
$statuses->isEmpty(); // false
$statuses->isNotEmpty(); // true
$statuses->fromName('Paid')->unwrap(); // OrderStatus::Paid

$japanese->tryFromName('Unknown'); // null

foreach ($japanese as $name => $presentation) {
    echo $presentation->label();
}
```

## Construction, lookup and access

- `of()` selects the enum type; `wrapCasesAs()` returns a new standard collection with a replacement factory that receives the original native case. The default factory is `EnumCase::of(...)`. No wrapper is generated until needed, and wrappers are not cached.
- A factory must return an `EnumCase` wrapping the exact input case; non-wrapper results throw `TypeError`, different cases throw `LogicException`. Factory exceptions propagate, including in try lookups.
- `nameToElement()`, selection operations and iterators preserve declaration order and case-name keys. `foreach` and `count()` are supported. `random()` throws `ValueError` for an empty enum.
- `fromName()` / `fromValue()` throw `ValueError` for missing cases; their try variants return null for misses. Non-string names or non-int/string values throw `TypeError` even in weak mode. `has()` and `hasValue()` return false for invalid inputs. Pure logical values are case names.
- `names()`, `values()`, `count()`, `isEmpty()`, `isNotEmpty()`, `has()`, `hasValue()`, `qualifiedNames()` and `listQualifiedInfo()` do not create wrappers. `isEmpty()` checks whether the enum declares zero cases; `isNotEmpty()` is its complement. `valueToElement()` follows PHP array-key conversion rules and rejects duplicate resulting keys before invoking the factory.
- Custom readonly collection subclasses must pass an explicit typed factory to the protected parent constructor; the standard public factories create the base collection, not arbitrary subclasses.
- Compatibility note for upgrades from v2.0.0: the new final collection methods can conflict with methods already declared by custom subclasses. Rename conflicting methods before upgrading. See [migration from v2](migration-v3.md), including new `isEmpty()` and `isNotEmpty()` methods.

## Mapping operations

A map makes the source and target explicit. In an EnumCollection, a **case** is the original native enum instance; an **element** is the EnumCase wrapper created by the configured factory.

Continuing the presentation example, the pure OrderStatus enum has Pending and Paid cases:

```php
$statuses->nameToValue(); // ['Pending' => 'Pending', 'Paid' => 'Paid']
$statuses->valueToName(); // ['Pending' => 'Pending', 'Paid' => 'Paid']

$statuses->nameToCase()['Paid']; // OrderStatus::Paid
$statuses->valueToCase()['Paid']; // OrderStatus::Paid

$japanese->nameToElement()['Paid']; // OrderStatusPresentation wrapper
$japanese->valueToElement()['Paid']->unwrap(); // OrderStatus::Paid
```

For an int-backed Currency enum with JPY = 392, USD = 840 and EUR = 978, the same methods produce the following mappings:

| Operation | Result |
| --- | --- |
| `nameToValue()` | `['JPY' => 392, 'USD' => 840, 'EUR' => 978]` |
| `valueToName()` | `[392 => 'JPY', 840 => 'USD', 978 => 'EUR']` |
| `nameToCase()` | `['JPY' => Currency::JPY, ...]` |
| `valueToCase()` | `[392 => Currency::JPY, ...]` |
| `nameToElement()` | `['JPY' => EnumCase::of(Currency::JPY), ...]` |
| `valueToElement()` | `[392 => EnumCase::of(Currency::JPY), ...]` |

All maps preserve declaration order. Only element maps invoke the wrapper factory; case and scalar maps work directly with the native cases. Name-to-value maps retain original logical values, including numeric strings. Value-keyed maps use PHP array-key conversion (for example, the string '0' becomes the integer key 0) and throw LogicException on duplicate keys. Value-to-element maps validate all keys before invoking the factory. Empty enums return empty maps.

The native EnumCollections trait provides the four case and scalar maps as static operations. It has no wrapper factory, so it does not provide element maps. Native `cases()` remains a list, and `fromName()` / `fromValue()` remain individual strict lookups rather than map access.

## Qualified names and information

See [common native enum contracts](common.md#qualified-names-and-information).

## Selection operations

The four selection operations return arrays keyed by case name. Their generator counterparts evaluate selection lazily.

| Operation | Array result | Lazy generator |
| --- | --- | --- |
| General inclusion | `filter(array\|Closure $selector)` | `iterateFilter(array\|Closure $selector)` |
| General exclusion | `reject(array\|Closure $selector)` | `iterateReject(array\|Closure $selector)` |
| Explicit inclusion | `only(array $targets)` | `iterateOnly(array $targets)` |
| Explicit exclusion | `except(array $targets)` | `iterateExcept(array $targets)` |

```php
$statuses->filter(fn (EnumCase $case): bool => $case->is(OrderStatus::Paid));
$statuses->reject(fn (EnumCase $case): bool => $case->is(OrderStatus::Paid));
$statuses->only([OrderStatus::Paid]);
$statuses->except([OrderStatus::Paid]);

foreach ($statuses->iterateOnly([OrderStatus::Paid]) as $name => $case) {
    // ...
}
```

Array selection matches native case identity (including the case inside an `EnumCase` wrapper) or exact logical values, not wrapper reference identity. An empty array matches nothing: inclusion returns no elements and exclusion retains all elements. Closure selectors receive the configured wrapper. Array selection constructs only retained wrappers; closure selection constructs one wrapper per evaluated case.

The same selection operations are available as static methods on the native collection trait and [Class-based Enum](../../README-ClassBased.md). To exclude cases using a closure, use `reject()` or `iterateReject()`, not `except()` or `iterateExcept()`.

## Related examples

- [FilePermission](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Collections/FilePermission.php)
- [Presentation / OrderStatus](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Presentation/OrderStatus.php)

See also the [native enum traits](enum-traits.md).
