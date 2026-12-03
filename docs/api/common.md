# Common native enum contracts

[Documentation index](../README.md) · [Main README](../../README.md)

EnumEx lets you work with both pure enums (`UnitEnum` only) and backed enums (`BackedEnum`) through the same API, without having to distinguish between them.

For example, given a pure Direction enum with North and a string-backed Currency enum with JPY = 'JPY':

```php
use Notonza\PhpEnumEx\Extension\Case\EnumCase;

EnumCase::of(Direction::North)->value(); // 'North' (UnitEnum only)
EnumCase::of(Currency::JPY)->value();    // 'JPY' (BackedEnum)
```

A pure case's logical value is its name; a backed case's logical value is its original int or string backing value. The default string conversion uses the logical value. EnumCollection and the EnumCollections trait share the logical-value, lookup, and selection contracts. Native operations such as from() and tryFrom() remain specific to backed enums; the original native type is preserved.

## Qualified names and information

`qualifiedName()` identifies the case by its native enum class and case name; `qualifiedInfo()` also includes the exported backing value for backed cases. These are technical, human-readable strings for diagnostics, logs and developer tools, not stable business identifiers. Pure cases use only their qualified name. Neither method prints or changes state.

The following uses the [presentation example](../../README.md#1-presentation-and-context-specific-behavior).

```php
EnumCase::of(OrderStatus::Paid)->qualifiedName(); // e.g. 'App\\OrderStatus::Paid'
EnumCase::of(OrderStatus::Paid)->qualifiedInfo(); // e.g. 'App\\OrderStatus::Paid'
$statuses->qualifiedNames(); // list of qualified names
$statuses->listQualifiedInfo(' = '); // list of qualified information strings
```

The default delimiter is `' => '` for backed cases. Both collection operations return a list in declaration order without creating wrappers. The native traits provide the corresponding single-case and static collection operations.

See also [EnumCase](enum-case.md), [EnumCollection](enum-collection.md), and [native enum traits](enum-traits.md).
