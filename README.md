# php-enum

inspired from this article https://qiita.com/Hiraku/items/71e385b56dcaa37629fe (japanese)

The library requires PHP `^8.4`. Development and testing require PHP 8.4.1 or later within that range because of the PHPUnit version in `composer.lock`.

Run `composer install` and `vendor/bin/phpunit` to run the tests locally.

## Quick start to run examples
```bash
docker compose up -d --build
docker compose exec php bash

php examples/ClassBased/BasicMethods/Continent.php
```

## Class-based Enums
### Class Definition
#### Private or protected constructor way
```php
/**
 * @method static self ELEMENT1
 * @method static self ELEMENT2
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
 * @method static self ELEMENT2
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

## Native Enum Extensions

Prefer native PHP enums for new domain types. They already support methods, interfaces and stateless traits. Use `EnumExtension` when behavior belongs outside the enum (presentation, third-party integration, or a strategy), or when a wrapper needs inheritance or additional state.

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

### Extension contract

- Extensions wrap a native case; they are not themselves `UnitEnum` or `BackedEnum`.
- Concrete extensions should accept the specific enum type in a constructor or factory, and declare the generic type with `@extends EnumExtension<YourEnum>`.
- A subclass overriding the constructor must call `parent::__construct()` with the wrapped case. Readonly subclasses may add their own initialized readonly state.
- `unwrap()` returns the original case. `is()` and `isNot()` compare native case identity, even across different extension classes; additional wrapper state is ignored. Wrapper object identity is not guaranteed.
- `canonicalName()` uses the native enum class and case name. `debugOutput()` adds the exported backing value for backed cases; pure cases show only the canonical name.
- Use `BackedEnumExtension` for int/string backed enums. It provides `value()` and string conversion, and its constructor accepts only `BackedEnum`.
- Choose domain names for native enums and role-specific names for wrappers, e.g. `OrderStatus` and `OrderStatusPresentation`, or `AirmailWeight` and `AirmailRateStrategy`.

## Native Enum Traits

For enums you own, use traits to add shared operations without wrapping the enum:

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

## Native enum examples

Run each script independently after `composer install` (assertions enabled):

```bash
php -d zend.assertions=1 examples/NativeExtension/Presentation/OrderStatus.php
php -d zend.assertions=1 examples/NativeExtension/External/PaymentStatus.php
php -d zend.assertions=1 examples/NativeExtension/Inheritance/Permission.php
php -d zend.assertions=1 examples/NativeExtension/Strategies/AirmailPostage.php
php -d zend.assertions=1 examples/NativeExtension/Backed/Currency.php
php -d zend.assertions=1 examples/NativeTraits/Collections/EnumCollections.php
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
