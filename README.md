# php-enum

Extend PHP's native enums with reusable behavior, context-specific wrappers, and collection operations.

## Background

This library was originally created when PHP did not have built-in enums, inspired by [this article (Japanese)](https://qiita.com/Hiraku/items/71e385b56dcaa37629fe). Its class-based `Enum` made it possible to model enumerated values with type-specific behavior, properties, and inheritance.

PHP 8.1 introduced native enums, including support for methods, interfaces, and stateless traits. Many of the original library's use cases can now be handled directly by the language, making a custom enum implementation less necessary for new code.

`EnumExtension` was introduced to build on native enums rather than replace them. It uses composition to add behavior from outside the enum, keep context-specific concerns separate, and enable class inheritance and additional state. Native enum traits provide shared operations for enums whose definitions you control.

The original class-based `Enum` remains available for existing applications and for cases that require extensible sets of constants, inherited constant values, or scalar backing values beyond native enums' int/string support. It is not deprecated.

## Requirements and installation

The library requires PHP `^8.4`. Development and testing require PHP 8.4.1 or later within that range because of the PHPUnit version in `composer.lock`.

```bash
composer install
vendor/bin/phpunit
```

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

Keep the domain enum independent of presentation concerns. The wrapper can carry context such as a locale, which native enum cases cannot store as instance properties.

```php
use Gachakra\PhpEnum\EnumExtension;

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
            OrderStatus::Paid => $this->locale === 'ja' ? '支払い済み' : 'Paid',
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

The quick example above keeps localized labels outside the domain enum. The same enum can have separate wrappers for UI labels, colors, or other contexts without accumulating unrelated methods in its definition.

```php
$status = OrderStatus::Paid;

$ja = new OrderStatusPresentation($status, 'ja');
$en = new OrderStatusPresentation($status, 'en');

$ja->label(); // 支払い済み
$en->label(); // Paid
$ja->is($en); // true: both wrap the same native case
```

See [Presentation / OrderStatus](examples/NativeExtension/Presentation/OrderStatus.php).

#### 2. Extend an enum from a third-party library

Suppose a vendor SDK exposes a `PaymentStatus` enum. Application-specific policies can be added without modifying the SDK or wrapping its values in a second enum definition.

```php
use Gachakra\PhpEnum\EnumExtension;
use Examples\NativeExtension\External\Vendor\PaymentStatus;

/** @extends EnumExtension<PaymentStatus> */
final readonly class PaymentStatusPolicy extends EnumExtension {

    public static function from(PaymentStatus $status): self {
        return new self($status);
    }

    public function requiresNotification(): bool {
        return match ($this->unwrap()) {
            PaymentStatus::Succeeded, PaymentStatus::Failed => true,
            PaymentStatus::Processing, PaymentStatus::Refunded => false,
        };
    }
}

$policy = PaymentStatusPolicy::from(PaymentStatus::Failed);
$policy->requiresNotification(); // true
$policy->unwrap() === PaymentStatus::Failed; // true
```

The example simulates a vendor SDK; replace the imported enum with the actual vendor type in an application. See [External / PaymentStatus](examples/NativeExtension/External/PaymentStatus.php).

#### 3. Share and specialize behavior through inheritance

Native enums cannot inherit from other enums or classes. Extension classes can share implementation through an abstract parent and specialize it for distinct enum types.

```php
use Gachakra\PhpEnum\BackedEnumExtension;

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

See [Inheritance / Permission](examples/NativeExtension/Inheritance/Permission.php).

#### 4. Strategy: vary behavior without changing the enum

Use a single native enum for weight categories and choose a strategy according to the destination. Each strategy receives the same type of enum case but supplies a different implementation.

```php
use Gachakra\PhpEnum\EnumExtension;

enum AirmailWeight: int {
    case UpTo25Grams = 25;
    case UpTo50Grams = 50;
}

/** @extends EnumExtension<AirmailWeight> */
abstract readonly class AirmailRateStrategy extends EnumExtension {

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

The rates are illustrative, not current postal rates. See [Strategies / AirmailPostage](examples/NativeExtension/Strategies/AirmailPostage.php).

#### 5. Backed enum extensions

When the wrapper needs access to an int/string backing value, extend `BackedEnumExtension`. It adds `value()` and string conversion while retaining the original native case.

```php
use Gachakra\PhpEnum\BackedEnumExtension;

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
            Currency::USD => '
- Extensions wrap a native case; they are not themselves `UnitEnum` or `BackedEnum`.
- Concrete extensions should accept the specific enum type in a constructor or factory, and declare the generic type with `@extends EnumExtension<YourEnum>`.
- A subclass overriding the constructor must call `parent::__construct()` with the wrapped case. Readonly subclasses may add their own initialized readonly state.
- `unwrap()` returns the original case. `is()` and `isNot()` compare native case identity, even across different extension classes; additional wrapper state is ignored. Wrapper object identity is not guaranteed.
- `canonicalName()` uses the native enum class and case name. `debugOutput()` adds the exported backing value for backed cases; pure cases show only the canonical name.
- Use `BackedEnumExtension` for int/string backed enums. It provides `value()` and string conversion, and its constructor accepts only `BackedEnum`.
- Choose domain names for native enums and role-specific names for wrappers, e.g. `OrderStatus` and `OrderStatusPresentation`, or `AirmailWeight` and `AirmailRateStrategy`.

,
            Currency::EUR => '€',
        };
    }
}

$currency = CurrencyFormatter::from(Currency::JPY);
$currency->value(); // 'JPY'
$currency->symbol(); // '¥'
```

See [Backed / Currency](examples/NativeExtension/Backed/Currency.php).

For a simple method that naturally belongs to an enum you control, prefer an ordinary native enum method. A stateless helper or service may also be simpler than a wrapper when object state, inheritance, and instance-style APIs are not needed.

### Extension contract

- Extensions wrap a native case; they are not themselves `UnitEnum` or `BackedEnum`.
- Concrete extensions should accept the specific enum type in a constructor or factory, and declare the generic type with `@extends EnumExtension<YourEnum>`.
- A subclass overriding the constructor must call `parent::__construct()` with the wrapped case. Readonly subclasses may add their own initialized readonly state.
- `unwrap()` returns the original case. `is()` and `isNot()` compare native case identity, even across different extension classes; additional wrapper state is ignored. Wrapper object identity is not guaranteed.
- `canonicalName()` uses the native enum class and case name. `debugOutput()` adds the exported backing value for backed cases; pure cases show only the canonical name.
- Use `BackedEnumExtension` for int/string backed enums. It provides `value()` and string conversion, and its constructor accepts only `BackedEnum`.
- Choose domain names for native enums and role-specific names for wrappers, e.g. `OrderStatus` and `OrderStatusPresentation`, or `AirmailWeight` and `AirmailRateStrategy`.

## Native Enum Traits

For enums you own, use traits to add shared operations without wrapping the enum. This is useful when collection operations or debugging helpers should be available directly on several native enum types, but there is no need for an extension object:

```php
use Gachakra\PhpEnum\Traits\BackedEnumCollections;
use Gachakra\PhpEnum\Traits\EnumMethods;

enum Status: string {
    use BackedEnumCollections;
    use EnumMethods;

    case Pending = 'pending';
    case Paid = 'paid';
}

Status::names(); // ['Pending', 'Paid']
Status::values(); // ['pending', 'paid']
Status::filter(['paid']); // ['Paid' => Status::Paid]
Status::fromValue('paid') === Status::Paid; // true
Status::Paid->debugOutput(); // Status::Paid => 'paid'
```

- `EnumCollections` works with pure and backed enums: `elements()`, `names()`, `count()`, `has()`, `of()`, `filter()`, `iterate()`, `iterateExcept()`, `random()`, `listDebugOutput()`.
- `BackedEnumCollections` includes `EnumCollections` and adds `values()`, `hasValue()`, strict `fromValue()`, and `valueToElement()`. Use it only on backed enums. Native `from()` / `tryFrom()` are unchanged.
- `EnumMethods` adds `is()`, `isNot()`, `canonicalName()`, and `debugOutput()` to pure or backed enums. All traits are stateless.
- Collections preserve declaration order. `elements()`, `filter()`, and the iterators preserve case-name keys. A closure receives the case; an array selects by native case identity or strictly equal backing value (backed enums only). Unsupported array entries do not match.
- `of()` and strict `fromValue()` throw `ValueError` for unknown names or values; `fromValue()` throws `TypeError` for inputs other than int/string, including Stringable objects, even from weakly typed callers. `random()` throws `ValueError` for an empty enum.
- `valueToElement()` follows PHP array key conversion rules: integer-like string keys become integers.
- Traits are opt-in and introduce method names that must not conflict with other methods in the enum. They do not replace the native `cases()`, `from()`, or `tryFrom()` APIs.

### Running the native enum examples

Run each script independently after `composer install` (assertions enabled):

```bash
php -d zend.assertions=1 examples/NativeExtension/Presentation/OrderStatus.php
php -d zend.assertions=1 examples/NativeExtension/External/PaymentStatus.php
php -d zend.assertions=1 examples/NativeExtension/Inheritance/Permission.php
php -d zend.assertions=1 examples/NativeExtension/Strategies/AirmailPostage.php
php -d zend.assertions=1 examples/NativeExtension/Backed/Currency.php
php -d zend.assertions=1 examples/NativeTraits/Collections/EnumCollections.php
```

## Running examples in Docker

```bash
docker compose up -d --build
docker compose exec php bash

php -d zend.assertions=1 examples/NativeExtension/Presentation/OrderStatus.php
```

## Class-based Enums

The original class-based implementation remains supported. For new code, prefer native enums unless the set of constants itself needs to be inherited or changed, or an existing integration requires the original API. For example, seasonal subclasses can add or override room-price constants (see [Inheritance / HotelPriceTable](examples/ClassBased/Inheritance/HotelPriceTable.php)). For a fixed set of rooms with different pricing behavior, native enums with separate strategies may be a better fit.

### Class Definition
#### Private or protected constructor way
```php
use Gachakra\PhpEnum\Enum;

/**
 * @method static self ELEMENT1()
 * @method static self ELEMENT2()
 */
class PrivateEnumChild extends Enum
{
    const ELEMENT1 = 'element1';
    const ELEMENT2 = 'element2';
}

PrivateEnumChild::ELEMENT1(); // Instantiate an enum element using internal cache
```
#### Public constructor way
```php
/**
 * @method static self ELEMENT1
 * @method static self ELEMENT2()
 */
class PublicEnumChild extends Enum
{
    const ELEMENT1 = 'element1';
    const ELEMENT2 = 'element2';
    
    public function __construct(string $value)
    {
        parent::__construct($value);
    }
}

PublicEnumChild::ELEMENT1(); // Instantiate an enum element using internal cache
new PublicEnumChild(PublicEnumChild::ELEMENT2); // Create new enum element instance not using internal cache
```

### Basic Methods
```php
$element = PublicEnumChild::ELEMENT1();

$element->is(PublicEnumChild::of('ELEMENT1')); // true
$element->is(PublicEnumChild::fromValue('element1')); // true
$element->is(PublicEnumChild::elements()['ELEMENT1']); // true
$element->is(PublicEnumChild::valueToElement()['element1']); // true
```

`filter()` accepts a closure or an array of enum elements and values. It preserves the constant names as keys and compares raw values strictly.

```php
PublicEnumChild::filter(fn (PublicEnumChild $element): bool => $element->is(PublicEnumChild::ELEMENT1()));
PublicEnumChild::filter(['element1', PublicEnumChild::ELEMENT2()]);
```

### Constants that share a method name

PHP resolves method names case-insensitively. If `ExampleEnum` defines a `FILTER` constant, `ExampleEnum::FILTER()` resolves to the existing `filter()` method. Retrieve the enum element by its constant name with `ExampleEnum::of('FILTER')`.

### Dispatching on enum objects

`switch` compares enum objects with `==`, the same comparison as `Enum::is()`. Separate instances of the same class with equal properties can match. Both functions below use `AirmailWeightType` from the [AirMail example](examples/ClassBased/Strategies/AirmailPostage.php).

```php
function asiaRateWithSwitch(AirmailWeightType $weight): int {
    switch ($weight) {
        case AirmailWeightType::UP_TO_25_GRAMS():
            return 90;
        case AirmailWeightType::UP_TO_50_GRAMS():
            return 160;
        default:
            throw new DomainException('Unsupported airmail weight ' . $weight->name());
    }
}
```

A direct `match ($weight)` uses `===` and requires the same object instance. To use enum equality with `match (true)`, call `is()` in each arm. The `AirmailWeightType` parameter makes `is()` available, and `default` handles any case the rate table does not cover.

```php
function asiaRateWithMatch(AirmailWeightType $weight): int {
    return match (true) {
        $weight->is(AirmailWeightType::UP_TO_25_GRAMS()) => 90,
        $weight->is(AirmailWeightType::UP_TO_50_GRAMS()) => 160,
        default => throw new DomainException('Unsupported airmail weight ' . $weight->name()),
    };
}
```

### Wrapping a native enum

An `Enum` subclass can wrap a native backed enum for callers that already use `Status::OPEN()` or `Status::elements()`. Define the backing values in the native enum and reference them in the class constants. The wrapper can keep the case names expected by existing callers and provide conversions in both directions.

```php
use Gachakra\PhpEnum\Enum;

enum NativeStatus: string {
    case Open = 'open';
    case Closed = 'closed';
}

/**
 * @method static self OPEN()
 * @method static self CLOSED()
 */
final class Status extends Enum {
    private const string OPEN = NativeStatus::Open->value;
    private const string CLOSED = NativeStatus::Closed->value;

    public static function fromNative(NativeStatus $status): self {
        return self::fromValue($status->value);
    }

    public function toNative(): NativeStatus {
        return NativeStatus::from((string) $this->value());
    }
}

Status::OPEN()->toNative() === NativeStatus::Open; // true
Status::fromNative(NativeStatus::Closed)->is(Status::CLOSED()); // true
Status::elements()['OPEN']->is(Status::OPEN()); // true
```

### Class-based enum examples

The original class-based enum examples are grouped under `examples/ClassBased/`:

```bash
php -d zend.assertions=1 examples/ClassBased/Attributes/Continent.php
php -d zend.assertions=1 examples/ClassBased/BasicMethods/Continent.php
php -d zend.assertions=1 examples/ClassBased/Inheritance/HotelPriceTable.php
php -d zend.assertions=1 examples/ClassBased/Properties/Continent.php
php -d zend.assertions=1 examples/ClassBased/Strategies/AirmailPostage.php
```

Run each example independently.
