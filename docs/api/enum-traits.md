# Native enum traits

[Documentation index](../README.md) · [Main README](../../README.md)

For enums you own, use traits to add shared operations without wrapping the enum. This is useful when collection operations or debugging helpers should be available directly on several native enum types, but there is no need for an extension object:

```php
use Notonza\PhpEnumEx\EnumTraits\EnumCollections;
use Notonza\PhpEnumEx\EnumTraits\EnumMethods;

enum Status: string {
    use EnumCollections;
    use EnumMethods;

    case Pending = 'pending';
    case Paid    = 'paid';
}

Status::names(); // ['Pending', 'Paid']
Status::values(); // ['pending', 'paid']
Status::only(['paid']); // ['Paid' => Status::Paid]
Status::except([Status::Paid]); // ['Pending' => Status::Pending]
Status::fromValue('paid') === Status::Paid; // true
Status::Paid->qualifiedInfo(); // Status::Paid => 'paid'
```

`EnumCollections` works with pure and backed enums. Both support the following static operations:

| Category | Methods |
| --- | --- |
| Lookup | `of()` (alias of `fromName()`), `fromName()`, `tryFromName()`, `fromValue()`, `tryFromValue()`, `random()` |
| Inspection | `names()`, `values()`, `count()`, `has()`, `hasValue()` |
| Mapping | `nameToCase()`, `nameToValue()`, `valueToCase()`, `valueToName()` |
| Selection | `filter()`, `reject()`, `only()`, `except()` |
| Iteration | `iterate()`, `iterateFilter()`, `iterateReject()`, `iterateOnly()`, `iterateExcept()` |
| Qualified information | `qualifiedNames()`, `listQualifiedInfo()` |


- `EnumMethods` adds `value()`, `is()`, `isNot()`, `qualifiedName()` and `qualifiedInfo()`. Both traits are stateless.
- Collection operations follow the same strict lookup, matching, key and order rules as the instance collection, but yield native cases rather than wrappers. Closure predicates receive native cases. Built-in operations use the declared native cases directly, not other application-overridable trait methods.
- Pure enum logical values are case names; backed enum logical values are backing values. Native `cases()`, `from()` and `tryFrom()` are unchanged. Traits are opt-in; resolve method-name conflicts in the consuming enum.

For example, a pure enum can use exactly the same value operations:

```php
enum Direction {
    use EnumCollections;
    use EnumMethods;

    case North;
    case South;
}

Direction::values(); // ['North', 'South']
Direction::fromValue('North') === Direction::North; // true
Direction::North->value(); // 'North'
```

## Working with bit flags

An int-backed enum can represent individual permission flags. A bitwise OR combines them into an integer mask; `filter()` and `reject()` can then select granted and denied permissions using a shared predicate.

```php
use Notonza\PhpEnumEx\EnumTraits\EnumCollections;

enum FilePermission: int {
    use EnumCollections;

    case READ    = 1 << 0;
    case WRITE   = 1 << 1;
    case EXECUTE = 1 << 2;

    /** @return array<string, self> */
    public static function granted(int $mask): array {
        return self::filter(
            fn (self $permission): bool
                => $permission->isGrantedBy($mask),
        );
    }

    /** @return array<string, self> */
    public static function denied(int $mask): array {
        return self::reject(
            fn (self $permission): bool
                => $permission->isGrantedBy($mask),
        );
    }

    public function isGrantedBy(int $mask): bool {
        return ($mask & $this->value) === $this->value;
    }
}

$mask = FilePermission::READ->value
      | FilePermission::WRITE->value;

FilePermission::READ->isGrantedBy($mask);    // true
FilePermission::EXECUTE->isGrantedBy($mask); // false

array_keys(FilePermission::granted($mask)); // ['READ', 'WRITE']
array_keys(FilePermission::denied($mask));  // ['EXECUTE']
```

The mask is an integer, not an enum case. The collections contain the declared cases only, and unknown bits do not produce additional cases. This is a simplified bit-flag example, not a complete authorization policy.

See [Collections / FilePermission](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeTraits/Collections/FilePermission.php) and the [class-based inheritance variant](../../README-ClassBased.md#extend-bit-flags-through-inheritance).

## Combine library traits with your own traits

The library's collection methods can serve as building blocks for application-specific traits. For example, a custom `JoinsEnumValues` trait can turn all backing values into a comma- or semicolon-delimited list for an API filter or export configuration.

```php
enum ShipmentStatus: string {
    use EnumCollections;
    use JoinsEnumValues;

    case Unspecified = '';
    case Pending     = '0';
    case Shipped     = '1';
    case Delivered   = '2';
}

ShipmentStatus::joinValues();                    // ',0,1,2'
ShipmentStatus::joinValues(';', skipEmpty: true); // '0;1;2'
```

`JoinsEnumValues` is an example of an application-defined trait, not a library API. It builds on `values()` and optionally excludes empty strings while preserving valid values such as `'0'`. See [UseTrait / JoinsEnumValues](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeTraits/UseTrait/JoinsEnumValues.php).

See [collection operations](enum-collection.md) and [common contracts](common.md).
