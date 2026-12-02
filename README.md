# PHP EnumEx

[![Latest Stable Version](https://img.shields.io/packagist/v/notonza/php-enumex)](https://packagist.org/packages/notonza/php-enumex)

**Same enum, different behavior.**

EnumEx (pronounced "enum-ex") stands for **Enum Extension**, bringing extra flexibility and expressiveness to PHP enums.

Native enum extensions, reusable enum traits, and [class-based enums](README-ClassBased.md) for PHP >= 8.4.

Define a native enum once:

```php
enum AirmailWeight: int {
    case UpTo25Grams = 25;
    case UpTo50Grams = 50;
}
```

Create a shared strategy and specialize its behavior through inheritance:

```php
abstract readonly class AirmailRateStrategy extends EnumExtension {

    final protected function __construct(AirmailWeight $weight) {
        parent::__construct($weight);
    }

    final public static function from(AirmailWeight $weight): static {
        return new static($weight);
    }

    abstract public function postage(): int;
}

final readonly class AsiaAirmailRate extends AirmailRateStrategy {

    public function postage(): int {
        return match ($this->unwrap()) {
            AirmailWeight::UpTo25Grams => 90,
            AirmailWeight::UpTo50Grams => 160,
        };
    }
}

final readonly class EuropeAirmailRate extends AirmailRateStrategy {

    public function postage(): int {
        return match ($this->unwrap()) {
            AirmailWeight::UpTo25Grams => 110,
            AirmailWeight::UpTo50Grams => 190,
        };
    }
}
```

Use the same enum case with different implementations:

```php
$weight = AirmailWeight::UpTo25Grams;

AsiaAirmailRate::from($weight)->postage();   // 90
EuropeAirmailRate::from($weight)->postage(); // 110
```

The original enum remains unchanged. New strategies can be added without modifying its definition or existing strategies.

See the [complete strategy example](https://github.com/gachakra/php-enum/blob/25f0bf2d4f8ab304a3d2509010e362484425e34c/examples/NativeExtension/Strategies/AirmailPostage.php). Imports and generic PHPDoc are omitted here for brevity, and the rates are illustrative.

Native enums you control can also gain common operations directly through [traits](#native-enum-traits), without a wrapper:

```php
enum Currency: string {

    use BackedEnumCollections;
    use EnumMethods;

    case JPY = 'JPY';
    case USD = 'USD';
    case EUR = 'EUR';
}

Currency::names();                        // ['JPY', 'USD', 'EUR']
Currency::filter(['JPY', Currency::USD]); // ['JPY' => Currency::JPY, 'USD' => Currency::USD]
Currency::except(['JPY', Currency::USD]); // ['EUR' => Currency::EUR]
Currency::JPY->debugOutput();             // Currency::JPY => 'JPY'
```

## Background

This library was originally created in 2019 for PHP >= 7.0, when PHP did not yet have built-in enums, inspired by [this article (Japanese)](https://qiita.com/Hiraku/items/71e385b56dcaa37629fe). Its class-based `Enum` made it possible to model enumerated values with type-specific behavior, properties, and inheritance.

PHP 8.1 introduced native enums, including support for methods, interfaces, and stateless traits. Many of the original library's use cases can now be handled directly by the language, making a custom enum implementation less necessary for new code.

`EnumExtension` was introduced to build on native enums rather than replace them. It uses composition to add behavior from outside the enum, keep context-specific concerns separate, and enable class inheritance and additional state. Native enum traits provide shared operations for enums whose definitions you control.

The original class-based `Enum` remains available for existing applications and for cases that require extensible sets of constants, inherited constant values, or scalar backing values beyond native enums' int/string support. It is not deprecated. See the [Class-based Enum documentation](README-ClassBased.md) for usage and examples.

## Requirements and installation

The Composer package is `notonza/php-enumex` (formerly `gachakra/php-enum`). Its PSR-4 root namespace is `Notonza\PhpEnumEx`.

The library requires PHP `^8.4`. Development and testing require PHP 8.4.1 or later within that range because of the PHPUnit version in `composer.lock`.

To install into another project, use Composer once the package is available through your configured repository:

```bash
composer require notonza/php-enumex
```

For local development from a Git checkout:

```bash
composer install
vendor/bin/phpunit
```

The public APIs are organized by approach:

| Namespace | Purpose |
| --- | --- |
| `Notonza\PhpEnumEx\NativeExtension` | Native enum extension classes |
| `Notonza\PhpEnumEx\NativeTraits` | Reusable native enum traits |
| `Notonza\PhpEnumEx\ClassBased` | Original class-based Enum and its exceptions |

The `Internal` namespace is not a public API.

## Choosing an approach

| Approach | When to use it |
| --- | --- |
| Native enum | The default for a fixed set of domain values and intrinsic domain behavior. |
| `EnumExtension` / `BackedEnumExtension` | Add behavior outside an enum, support multiple contexts, reuse behavior through inheritance, or carry additional state. |
| Native enum traits | Add common collection, comparison, and debugging operations to enums you own. |
| Class-based `Enum` | Maintain existing integrations or model enum-like constant sets that can be extended or overridden through inheritance. |

## Native Enum Extensions

Prefer native PHP enums for new domain types. Keep behavior intrinsic to the domain in the enum itself when appropriate. Use `EnumExtension` when the behavior belongs outside that enum or needs a class-based extension mechanism.

### Quick example: presentation and additional state

Keep presentation concerns out of the domain layer. An order status is a domain concept, but its display label, color, icon, and localization are presentation concerns. Adding them directly to the domain enum would couple it to the needs of the UI. An extension keeps those responsibilities separate without changing the original enum.

The wrapper can also carry context such as a locale, which native enum cases cannot store as instance properties.

```php
use Notonza\PhpEnumEx\NativeExtension\EnumExtension;

enum OrderStatus {
    case Pending;
    case Paid;
}

/** @extends EnumExtension<OrderStatus> */
final readonly class OrderStatusPresentation extends EnumExtension {

    public function __construct(OrderStatus $status, private string $locale) {
        parent::__construct($status);
    }

    public function label(): string {
        return match ($this->unwrap()) {
            OrderStatus::Pending => $this->locale === 'ja' ? '支払い待ち' : 'Pending',
            OrderStatus::Paid    => $this->locale === 'ja' ? '支払い済み' : 'Paid',
        };
    }
}

$view = new OrderStatusPresentation(OrderStatus::Paid, 'ja');
$view->label(); // 支払い済み
$view->unwrap() === OrderStatus::Paid; // true
$view->is(OrderStatus::Paid); // true
```

### Useful patterns

#### 1. Presentation and other context-specific behavior

The presentation example above keeps localized labels outside the domain enum. The same enum can have separate wrappers for UI labels, colors, or other contexts without accumulating unrelated methods in its definition.

```php
$status = OrderStatus::Paid;

$ja = new OrderStatusPresentation($status, 'ja');
$en = new OrderStatusPresentation($status, 'en');

$ja->label(); // 支払い済み
$en->label(); // Paid
$ja->is($en); // true: both wrap the same native case
```

See [Presentation / OrderStatus](https://github.com/gachakra/php-enum/blob/25f0bf2d4f8ab304a3d2509010e362484425e34c/examples/NativeExtension/Presentation/OrderStatus.php).

#### 2. Extend an enum from a third-party library

Suppose a vendor SDK exposes a `PaymentStatus` enum. Application-specific policies can be added without modifying the SDK or wrapping its values in a second enum definition.

```php
use Notonza\PhpEnumEx\NativeExtension\EnumExtension;
use Examples\NativeExtension\External\Vendor\PaymentStatus;

/** @extends EnumExtension<PaymentStatus> */
final readonly class PaymentStatusPolicy extends EnumExtension {

    public static function from(PaymentStatus $status): self {
        return new self($status);
    }

    public function requiresNotification(): bool {
        return match ($this->unwrap()) {
            PaymentStatus::Succeeded, PaymentStatus::Failed    => true,
            PaymentStatus::Processing, PaymentStatus::Refunded => false,
        };
    }
}

$policy = PaymentStatusPolicy::from(PaymentStatus::Failed);
$policy->requiresNotification(); // true
$policy->unwrap() === PaymentStatus::Failed; // true
```

The example simulates a vendor SDK; replace the imported enum with the actual vendor type in an application. See [External / PaymentStatus](https://github.com/gachakra/php-enum/blob/25f0bf2d4f8ab304a3d2509010e362484425e34c/examples/NativeExtension/External/PaymentStatus.php).

#### 3. Share and specialize behavior through inheritance

Native enums cannot inherit from other enums or classes. Extension classes can share implementation through an abstract parent and specialize it for distinct enum types.

```php
use Notonza\PhpEnumEx\NativeExtension\BackedEnumExtension;

/**
 * @template TCase of BackedEnum
 * @extends BackedEnumExtension<TCase>
 */
abstract readonly class PermissionPolicy extends BackedEnumExtension {

    abstract public function level(): int;

    final public function allows(int $requiredLevel): bool {
        return $this->level() >= $requiredLevel;
    }
}
```

For example, `ArticleAccess` and `UserAccess` can extend this policy for `ArticlePermission` and `UserPermission` respectively, sharing level comparisons while defining their own operations. This assumes a hierarchical permission model; real authorization rules may require additional checks.

```php
ArticleAccess::from(ArticlePermission::Write)->canPublish(); // false
UserAccess::from(UserPermission::Admin)->canDeleteUser(); // true
```

See [Inheritance / Permission](https://github.com/gachakra/php-enum/blob/25f0bf2d4f8ab304a3d2509010e362484425e34c/examples/NativeExtension/Inheritance/Permission.php).

#### 4. Strategy: vary behavior without changing the enum

Use a single native enum for weight categories and choose a strategy according to the destination. Each strategy receives the same type of enum case but supplies a different implementation. This example fixes the strategy constructor so the inherited factory can safely instantiate every subclass. If strategies require different constructor arguments, define factories in their concrete classes instead.

```php
use Notonza\PhpEnumEx\NativeExtension\EnumExtension;

enum AirmailWeight: int {
    case UpTo25Grams = 25;
    case UpTo50Grams = 50;
}

/** @extends EnumExtension<AirmailWeight> */
abstract readonly class AirmailRateStrategy extends EnumExtension {

    final protected function __construct(AirmailWeight $weight) {
        parent::__construct($weight);
    }

    final public static function from(AirmailWeight $weight): static {
        return new static($weight);
    }

    abstract public function postage(): int;
}

final readonly class AsiaAirmailRate extends AirmailRateStrategy {

    public function postage(): int {
        return match ($this->unwrap()) {
            AirmailWeight::UpTo25Grams => 90,
            AirmailWeight::UpTo50Grams => 160,
        };
    }
}
```

With the other strategies defined in the example:

```php
$weight = AirmailWeight::UpTo25Grams;

AsiaAirmailRate::from($weight)->postage(); // 90
EuropeAirmailRate::from($weight)->postage(); // 110
AfricaAirmailRate::from($weight)->postage(); // 130
```

The rates are illustrative, not current postal rates. See [Strategies / AirmailPostage](https://github.com/gachakra/php-enum/blob/25f0bf2d4f8ab304a3d2509010e362484425e34c/examples/NativeExtension/Strategies/AirmailPostage.php).

#### 5. Backed enum extensions

When the wrapper needs access to an int/string backing value, extend `BackedEnumExtension`. It adds `value()` and string conversion while retaining the original native case.

```php
use Notonza\PhpEnumEx\NativeExtension\BackedEnumExtension;

enum Currency: string {
    case JPY = 'JPY';
    case USD = 'USD';
    case EUR = 'EUR';
}

/** @extends BackedEnumExtension<Currency> */
final readonly class CurrencyFormatter extends BackedEnumExtension {

    public static function from(Currency $currency): self {
        return new self($currency);
    }

    public function symbol(): string {
        return match ($this->unwrap()) {
            Currency::JPY => '¥',
            Currency::USD => '$',
            Currency::EUR => '€',
        };
    }
}

$currency = CurrencyFormatter::from(Currency::JPY);
$currency->value(); // 'JPY'
$currency->symbol(); // '¥'
```

See [Backed / Currency](https://github.com/gachakra/php-enum/blob/25f0bf2d4f8ab304a3d2509010e362484425e34c/examples/NativeExtension/Backed/Currency.php).

An int-backed enum can also keep its numeric values separate from their display format. For example, a byte unit has an exact integer value, while its formatter adds thousands separators without changing the original case.

```php
enum ByteUnit: int {

    case BYTE     = 1;
    case KIBIBYTE = 1 << 10;
    case MEBIBYTE = 1 << 20;
    case GIBIBYTE = 1 << 30;
}

/** @extends BackedEnumExtension<ByteUnit> */
final readonly class ByteUnitFormatter extends BackedEnumExtension {

    public static function from(ByteUnit $unit): self {
        return new self($unit);
    }

    public function bytes(): int {
        return (int)$this->value();
    }

    public function formattedBytes(): string {
        return number_format($this->bytes());
    }
}

$unit = ByteUnitFormatter::from(ByteUnit::MEBIBYTE);

$unit->bytes();          // 1048576
$unit->formattedBytes(); // '1,048,576'
```

See [Backed / ByteUnit](https://github.com/gachakra/php-enumex/blob/ca02ffdf2104698b021c78662ac65837993e423d/examples/NativeExtension/Backed/ByteUnit.php). The formatting convention is illustrative and independent of locale.

For a simple method that naturally belongs to an enum you control, prefer an ordinary native enum method. A stateless helper or service may also be simpler than a wrapper when object state, inheritance, and instance-style APIs are not needed.

### Extension contract

- Extensions wrap a native case; they are not themselves `UnitEnum` or `BackedEnum`.
- Concrete extensions should accept the specific enum type in a constructor or factory, and declare the generic type with `@extends EnumExtension<YourEnum>`.
- A subclass overriding the constructor must call `parent::__construct()` with the wrapped case. Readonly subclasses may add their own initialized readonly state. If the parent constructor is omitted, case access throws `LogicException`. Readonly does not enforce deep immutability of additional objects.
- `unwrap()` returns the original case. `is()` and `isNot()` compare native case identity, even across different extension classes; additional wrapper state is ignored. Wrapper object identity is not guaranteed.
- `canonicalName()` uses the native enum class and case name. `debugOutput()` adds the exported backing value for backed cases; pure cases show only the canonical name.
- Use `BackedEnumExtension` for int/string backed enums. It provides `value()` and string conversion, and its constructor accepts only `BackedEnum`.
- Choose domain names for native enums and role-specific names for wrappers, e.g. `OrderStatus` and `OrderStatusPresentation`, or `AirmailWeight` and `AirmailRateStrategy`.

## Native Enum Traits

For enums you own, use traits to add shared operations without wrapping the enum. This is useful when collection operations or debugging helpers should be available directly on several native enum types, but there is no need for an extension object:

```php
use Notonza\PhpEnumEx\NativeTraits\BackedEnumCollections;
use Notonza\PhpEnumEx\NativeTraits\EnumMethods;

enum Status: string {
    use BackedEnumCollections;
    use EnumMethods;

    case Pending = 'pending';
    case Paid = 'paid';
}

Status::names(); // ['Pending', 'Paid']
Status::values(); // ['pending', 'paid']
Status::filter(['paid']); // ['Paid' => Status::Paid]
Status::except([Status::Paid]); // ['Pending' => Status::Pending]
Status::fromValue('paid') === Status::Paid; // true
Status::Paid->debugOutput(); // Status::Paid => 'paid'
```

- `EnumCollections` works with pure and backed enums: `elements()`, `names()`, `count()`, `has()`, `of()`, `filter()`, `except()`, `iterate()`, `iterateFilter()`, `iterateExcept()`, `random()`, `listDebugOutput()`.
- `BackedEnumCollections` includes `EnumCollections` and adds `values()`, `hasValue()`, strict `fromValue()`, and `valueToElement()`. Use it only on backed enums. Its backed-specific operations throw `LogicException` if applied to a non-backed enum. Native `from()` / `tryFrom()` are unchanged.
- `EnumMethods` adds `is()`, `isNot()`, `canonicalName()`, and `debugOutput()` to pure or backed enums. All traits are stateless.
- Collections preserve declaration order and case-name keys. `filter()` and `except()` return arrays of matching and non-matching cases respectively; `iterateFilter()` and `iterateExcept()` yield the corresponding cases lazily, while `iterate()` yields all cases. The four conditional operations accept a closure or an array. A closure receives the case; an array matches by native case identity or strictly equal backing value (backed enums only). Unsupported array entries do not match. An empty array matches no cases.
- `of()` and strict `fromValue()` throw `ValueError` for unknown names or values; `fromValue()` throws `TypeError` for inputs other than int/string, including Stringable objects, even from weakly typed callers. `random()` throws `ValueError` for an empty enum.
- `valueToElement()` follows PHP array key conversion rules: integer-like string keys become integers.
- Traits are opt-in and introduce method names that must not conflict with other methods in the enum. They do not replace the native `cases()`, `from()`, or `tryFrom()` APIs.

### Working with bit flags

An int-backed enum can represent individual permission flags. A bitwise OR combines them into an integer mask; `filter()` and `except()` can then select granted and denied permissions using a shared predicate.

```php
use Notonza\PhpEnumEx\NativeTraits\BackedEnumCollections;

enum FilePermission: int {

    use BackedEnumCollections;

    case READ    = 1 << 0;
    case WRITE   = 1 << 1;
    case EXECUTE = 1 << 2;

    public function isGrantedBy(int $mask): bool {
        return ($mask & $this->value) === $this->value;
    }

    /** @return array<string, self> */
    public static function granted(int $mask): array {
        return self::filter(
            fn (self $permission): bool
                => $permission->isGrantedBy($mask),
        );
    }

    /** @return array<string, self> */
    public static function denied(int $mask): array {
        return self::except(
            fn (self $permission): bool
                => $permission->isGrantedBy($mask),
        );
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

See [Collections / FilePermission](https://github.com/gachakra/php-enumex/blob/ca02ffdf2104698b021c78662ac65837993e423d/examples/NativeTraits/Collections/FilePermission.php) and the [class-based inheritance variant](README-ClassBased.md#extend-bit-flags-through-inheritance).

### Combine library traits with your own traits

The library's collection methods can serve as building blocks for application-specific traits. For example, a custom `JoinsEnumValues` trait can turn all backing values into a comma- or semicolon-delimited list for an API filter or export configuration.

```php
enum ShipmentStatus: string {
    use BackedEnumCollections;
    use JoinsEnumValues;

    case Unspecified = '';
    case Pending = '0';
    case Shipped = '1';
    case Delivered = '2';
}

ShipmentStatus::joinValues();                    // ',0,1,2'
ShipmentStatus::joinValues(';', skipEmpty: true); // '0;1;2'
```

`JoinsEnumValues` is an example of an application-defined trait, not a library API. It builds on `values()` and optionally excludes empty strings while preserving valid values such as `'0'`. See [UseTrait / JoinsEnumValues](https://github.com/gachakra/php-enum/blob/25f0bf2d4f8ab304a3d2509010e362484425e34c/examples/NativeTraits/UseTrait/JoinsEnumValues.php).

### Running the native enum examples

The examples use directory-based `Examples\...` namespaces and are available in the linked source revision, not in the Composer dist archive. To run them, use a Git checkout of the corresponding version and run `composer install` first. Run each script independently with assertions enabled:

```bash
php -d zend.assertions=1 examples/NativeExtension/Presentation/OrderStatus.php
php -d zend.assertions=1 examples/NativeExtension/External/PaymentStatus.php
php -d zend.assertions=1 examples/NativeExtension/Inheritance/Permission.php
php -d zend.assertions=1 examples/NativeExtension/Strategies/AirmailPostage.php
php -d zend.assertions=1 examples/NativeExtension/Backed/Currency.php
php -d zend.assertions=1 examples/NativeExtension/Backed/ByteUnit.php
php -d zend.assertions=1 examples/NativeTraits/Collections/EnumCollections.php
php -d zend.assertions=1 examples/NativeTraits/Collections/FilePermission.php
php -d zend.assertions=1 examples/NativeTraits/UseTrait/JoinsEnumValues.php
```

## Running examples in Docker

From a Git checkout (not the installed Composer package):

```bash
docker compose up -d --build --remove-orphans
docker compose logs -f php
```

Docker is a CLI-only development environment; no HTTP service or host port is published. The `--remove-orphans` option also removes the obsolete Nginx service if you used an older checkout.

Wait until the PHP service logs show `Composer installation complete`. On the first run, dependencies may still be installing after the container starts. Press Ctrl+C to stop following the logs (the PHP container remains running), then enter the PHP container and run the example:

```bash
docker compose exec php bash

php -d zend.assertions=1 examples/NativeExtension/Presentation/OrderStatus.php
```


## Class-based Enums

The original class-based `Enum` is still part of this library. See its dedicated documentation for usage and examples.

[Read the Class-based Enum documentation](README-ClassBased.md).

I call it いーなめ
