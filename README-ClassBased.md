# Class-based Enums

Inspired by this article https://qiita.com/Hiraku/items/71e385b56dcaa37629fe (Japanese)

See the [main README](README.md) for native enum extensions and traits.

Define enum elements as class constants and add your own methods to encapsulate domain-specific behavior. Unlike native backed enums, class-based enums can use float values directly, as in this weight conversion example.

```php
use Notonza\PhpEnumEx\ClassBased\Enum;

/**
 * Method annotations for IDE support.
 *
 * @method static self GRAM()
 * @method static self KILOGRAM()
 * @method static self POUND()
 */
final class WeightUnit extends Enum {

    private const float GRAM     = 1.0;
    private const float KILOGRAM = 1000.0;
    private const float POUND    = 453.59237;

    public function toGrams(float $weight): float {
        return $weight * $this->value();
    }

    public function convert(float $weight, self $to): float {
        return $this->toGrams($weight) / $to->value();
    }
}

WeightUnit::KILOGRAM()->toGrams(2); // 2000.0

WeightUnit::KILOGRAM()->convert(2, WeightUnit::GRAM());  // 2000.0
WeightUnit::POUND()->convert(1, WeightUnit::KILOGRAM()); // 0.45359237
```

Integer values can also be used directly in domain-specific methods. For example, byte units can use bit shifts to define exact powers of two and expose both numeric and formatted values.

```php
/**
 * @method static self BYTE()
 * @method static self KIBIBYTE()
 * @method static self MEBIBYTE()
 * @method static self GIBIBYTE()
 */
final class ByteUnit extends Enum {

    private const int BYTE     = 1;
    private const int KIBIBYTE = 1 << 10;
    private const int MEBIBYTE = 1 << 20;
    private const int GIBIBYTE = 1 << 30;

    public function bytes(): int {
        return (int)$this->value();
    }

    public function formattedBytes(): string {
        return number_format($this->bytes());
    }
}

ByteUnit::MEBIBYTE()->bytes();          // 1048576
ByteUnit::MEBIBYTE()->formattedBytes(); // '1,048,576'
```

See [BasicMethods / ByteUnit](https://github.com/gachakra/php-enumex/blob/553c95e735aa88df371a59084cadb263815aba50/examples/ClassBased/BasicMethods/ByteUnit.php) and the [native enum extension counterpart](README.md#byte-units-same-enum-different-formatting).

## When to use class-based enums

The original class-based implementation remains supported. For new code, prefer native enums unless the set of constants itself needs to be inherited or changed, backing values beyond int and string are needed, or an existing integration requires the original API. For example, seasonal subclasses can add or override room-price constants (see [Inheritance / HotelPriceTable](https://github.com/gachakra/php-enumex/blob/553c95e735aa88df371a59084cadb263815aba50/examples/ClassBased/Inheritance/HotelPriceTable.php)). For a fixed set of rooms with different pricing behavior, native enums with separate strategies may be a better fit.

## Usage

### Constant value contract

Class-based enum constants support `bool`, `float`, `int`, `string` and `null`. All non-null constants in an enum, including inherited constants, must have the same PHP type; at most one `null` constant may coexist. Constant values must be unique under strict comparison. Arrays, objects and `NAN` are not supported; `INF` and `-INF` are allowed. See [Value-to-element maps and special float values](#value-to-element-maps-and-special-float-values) for the separate rules on PHP array keys.

### Class Definition

Enum elements are lazily instantiated and cached internally on a per-class basis. On the first access to an enum element, all elements of that class are instantiated and cached. Repeated factory calls for the same element return the same instance, while direct instantiation through a public constructor bypasses the instance cache.

#### Using a Protected Constructor

Inherit the protected constructor or define an accessible protected/public constructor. A private constructor declared in a subclass is not accessible to the base class's factories.
```php
use Notonza\PhpEnumEx\ClassBased\Enum;

/**
 * @method static self ELEMENT1()
 * @method static self ELEMENT2()
 */
class ProtectedEnumChild extends Enum
{
    const ELEMENT1 = 'element1';
    const ELEMENT2 = 'element2';
}

ProtectedEnumChild::ELEMENT1(); // Instantiate an enum element using the internal cache
```
#### Using a Public Constructor
```php
/**
 * @method static self ELEMENT1()
 * @method static self ELEMENT2()
 * @method static self ELEMENT3()
 */
class PublicEnumChild extends Enum
{
    const ELEMENT1 = 'element1';
    const ELEMENT2 = 'element2';
    const ELEMENT3 = 'element3';

    public function __construct(string $value)
    {
        parent::__construct($value);
    }
}

PublicEnumChild::ELEMENT1(); // Instantiate an enum element using the internal cache
new PublicEnumChild(PublicEnumChild::ELEMENT2); // Create a new enum element instance without using the internal cache
```

### Basic Methods

The original `equals()` method remains available; `is()` is an alias. The examples here use `is()` and `isNot()`.

```php
$element = PublicEnumChild::ELEMENT1();

$element->is(PublicEnumChild::of('ELEMENT1')); // true
$element->is(PublicEnumChild::fromValue('element1')); // true
$element->is(PublicEnumChild::elements()['ELEMENT1']); // true
$element->is(PublicEnumChild::valueToElement()['element1']); // true
```

`filter()` and `reject()` accept a closure or an array of enum elements and values (`$selector`), returning matching and non-matching elements respectively. `only()` and `except()` are array-only forms of `filter()` and `reject()` (`$targets`). All preserve constant names as keys and element order, compare enum elements by equality, and compare raw values strictly. An empty array matches no elements.

```php
PublicEnumChild::only([
    'element1',
    PublicEnumChild::ELEMENT2,
    PublicEnumChild::ELEMENT3(),
]);

PublicEnumChild::filter(
    fn (PublicEnumChild $element): bool
        => $element->isNot(PublicEnumChild::ELEMENT1()),
);

PublicEnumChild::reject(
    fn (PublicEnumChild $element): bool
        => $element->is(PublicEnumChild::ELEMENT1()),
);

PublicEnumChild::except([
    PublicEnumChild::ELEMENT1(),
]);
```

The last three calls return the same elements: `reject()` negates the predicate, while `except()` excludes explicitly specified targets.

`iterate()` yields all elements as a Generator. `iterateFilter()`, `iterateReject()`, `iterateOnly()` and `iterateExcept()` accept the same arguments as their array-returning counterparts and evaluate selection lazily as the iterator advances. All preserve element names as keys.

```php
foreach (PublicEnumChild::iterateExcept([
    PublicEnumChild::ELEMENT1(),
]) as $name => $element) {
    // ...
}
```

### Custom Methods

An enum subclass can define its own instance methods and static methods to encapsulate domain-specific behavior. The following example uses ordered integer status codes to represent a sequential order workflow.

```php
use Notonza\PhpEnumEx\ClassBased\Enum;

/**
 * @method static self PENDING()
 * @method static self CONFIRMED()
 * @method static self SHIPPED()
 * @method static self DELIVERED()
 */
final class OrderStatus extends Enum {

    public const int PENDING   = 10;
    public const int CONFIRMED = 20;
    public const int SHIPPED   = 30;
    public const int DELIVERED = 40;

    public static function fromCode(int $code): self {
        return self::fromValue($code);
    }

    public function code(): int {
        return (int)$this->value();
    }

    public function label(): string {
        return ucwords(str_replace('_', ' ', strtolower($this->name())));
    }

    public static function initial(): self {
        return self::PENDING();
    }

    public function next(): self {

        switch ($this) {
            case self::PENDING():
                return self::CONFIRMED();

            case self::CONFIRMED():
                return self::SHIPPED();

            case self::SHIPPED():
                return self::DELIVERED();

            default:
                throw new \DomainException("Cannot advance order status: $this");
        }
    }

    public function isBefore(self $other): bool {
        return $this->code() < $other->code();
    }

    public function isAfter(self $other): bool {
        return $this->code() > $other->code();
    }

    public function isShipped(): bool {
        return $this->code() >= self::SHIPPED;
    }
}
```

#### Usage

```php
// Access the raw constant value
OrderStatus::CONFIRMED; // 20

// Retrieve an enum element
$status = OrderStatus::fromCode(OrderStatus::CONFIRMED);

// Access domain-specific values
$status->code();  // 20
$status->label(); // 'Confirmed'

// Retrieve the initial status
OrderStatus::initial()->is(OrderStatus::PENDING()); // true

// Advance to the next status
$status->next()->code();  // 30
$status->next()->label(); // 'Shipped'

// Chain methods without modifying the original instance
$status->next()->next()->label(); // 'Delivered'
$status->label();                 // 'Confirmed'

// Compare the order of statuses
$status->isBefore(OrderStatus::SHIPPED()); // true
$status->isAfter(OrderStatus::PENDING());  // true

// Check whether the order has been shipped
$status->isShipped();                 // false
OrderStatus::DELIVERED()->isShipped(); // true

// Repeated factory calls return the same cached instance
OrderStatus::CONFIRMED() === $status; // true

// Advancing beyond the final status is not allowed
OrderStatus::DELIVERED()->next(); // throws DomainException
```

The integer codes represent both stored values and progression order in this example. The `next()` method explicitly defines valid forward transitions rather than calculating the next code arithmetically. It returns another enum element without modifying the original instance.

This example assumes a sequential workflow without branching states such as cancellation or returns.

### Extend bit flags through inheritance

Class-based enums can extend a set of integer permission flags by adding constants in a subclass. The inherited methods use late static binding so that the same collection operations work on the extended set.

```php
use Notonza\PhpEnumEx\ClassBased\Enum;

class FilePermission extends Enum {

    public const int READ    = 1 << 0;
    public const int WRITE   = 1 << 1;
    public const int EXECUTE = 1 << 2;

    public function isGrantedBy(int $mask): bool {
        $flag = $this->value();
        if (!is_int($flag)) {
            throw new \LogicException('Permission flag must be an integer');
        }

        return ($mask & $flag) === $flag;
    }

    /** @return array<string, static> */
    public static function granted(int $mask): array {
        return static::filter(
            fn (self $permission): bool
                => $permission->isGrantedBy($mask),
        );
    }

    /** @return array<string, static> */
    public static function denied(int $mask): array {
        return static::reject(
            fn (self $permission): bool
                => $permission->isGrantedBy($mask),
        );
    }
}

final class ExtendedFilePermission extends FilePermission {

    public const int DELETE = 1 << 3;
    public const int SHARE  = 1 << 4;
}

$mask = ExtendedFilePermission::READ
      | ExtendedFilePermission::WRITE
      | ExtendedFilePermission::SHARE;

ExtendedFilePermission::SHARE()->isGrantedBy($mask);  // true
ExtendedFilePermission::DELETE()->isGrantedBy($mask); // false

$granted = ExtendedFilePermission::granted($mask); // READ, WRITE, SHARE
$denied = ExtendedFilePermission::denied($mask);   // EXECUTE, DELETE

$granted['SHARE'] === ExtendedFilePermission::SHARE(); // true
FilePermission::has('SHARE'); // false
```

The mask remains an integer, while the collections contain enum elements of the called class. Each flag uses a distinct bit. The base class retains its original set of permissions; the subclass adds two flags without changing the inherited matching logic. The comments describe membership, not ordering across inherited constants.

See [Inheritance / FilePermission](https://github.com/gachakra/php-enumex/blob/59875a96a82a02e1c64d4f8132646af2bffd63bf/examples/ClassBased/Inheritance/FilePermission.php) and the [native enum trait counterpart](README.md#working-with-bit-flags).

### Value-to-element maps and special float values

`valueToElement()` uses PHP array keys (`int|string`). Integer and string values retain PHP's usual key semantics (including conversion of integer-like strings), booleans map to `0` / `1`, and `null` maps to the empty string. A float uses an integer key when it can be converted to an integer without loss; otherwise it uses a locale-independent round-trip string representation. The formatter tries increasing significant-digit precision (1 through 17) with `sprintf()`'s `%h` specifier and selects the first representation that converts back to the original float. This preserves distinct double-precision float values without depending on or changing PHP's `precision` and `serialize_precision` settings. For example, `0.1` becomes `'0.1'`, `0.10000000000000002` becomes `'0.10000000000000002'`, `1.25` and `1.75` become `'1.25'` and `'1.75'`, `1.0` becomes the integer key `1`, and infinities become `'INF'` and `'-INF'`. Very small or large values may use scientific notation. The enum's stored value remains a float; use `fromValue()` to look up a case by its original float without formatting a key.

The method throws `EnumDomainException` if two distinct enum values produce the same PHP array key (for example, `null` and `''`). It never silently overwrites an element. Use `elements()` for a name-keyed map or `fromValue()` for strict value lookup without converting a float to a key.

`NAN` is not a supported enum constant value because it never equals itself, even in a strict comparison. An enum declaring it throws `UnsupportedEnumValueTypeException` during constant validation. Other float values, including `INF` and `-INF`, remain valid for ordinary enum operations.

### Mapping and qualified information aliases

The historical Class-based Enum methods and their internal implementations remain unchanged. The newer naming conventions are available through aliases and simple projections of the existing operations.

| New name | Existing operation |
| --- | --- |
| `qualifiedName()` | `canonicalName()` |
| `qualifiedInfo($delimiter)` | `debugOutput($delimiter)` |
| `listQualifiedInfo($delimiter)` | `listDebugOutput($delimiter)` |
| `qualifiedNames()` | List of existing `canonicalName()` results |
| `nameToValue()` | `constants()` |
| `nameToElement()` / `nameToCase()` | `elements()` |
| `valueToCase()` | `valueToElement()` |
| `valueToName()` | Existing `valueToElement()` map projected to element names |

The case-named aliases return the existing cached class-based enum elements, not native UnitEnum instances. Name-to-value maps preserve original scalar/null values and retain constant validation. Value-keyed maps retain the existing key conversions and collision checks described above, including for floats and null. Qualified formatting preserves the historical format and configurable delimiter.

The original names are not deprecated or removed. New final methods may conflict with methods already declared in custom subclasses; rename conflicting subclass methods when upgrading to the next major release.

The aliases also reserve new case-insensitive method names for the purposes of constant shortcut calls. See the following migration note; retaining the original methods does not guarantee compatibility with every previously valid constant shortcut.

### Constants that share a method name

PHP resolves method names case-insensitively. If `ExampleEnum` defines a `FILTER` constant, `ExampleEnum::FILTER()` resolves to the existing `filter()` method. Retrieve the enum element by its constant name with `ExampleEnum::of('FILTER')`. The same applies to other collection method names, such as `REJECT`, `ONLY`, `EXCEPT` and `ITERATEFILTER`.

**Migration from v2:** the newly introduced method names are `qualifiedName`, `qualifiedInfo`, `qualifiedNames`, `listQualifiedInfo`, `nameToValue`, `nameToElement`, `nameToCase`, `valueToCase`, and `valueToName`. If a constant has any of these names (regardless of case), its previous `CONSTANT()` shortcut is shadowed by the declared method. A static alias may return a map or list instead of the element; a non-static alias called statically raises an error. Constant declarations and explicit lookups remain valid.

For example, if an existing enum defines integer constants NAMETOVALUE and QUALIFIEDNAME:

```php
ExampleEnum::of('NAMETOVALUE');   // the original cached element
ExampleEnum::of('QUALIFIEDNAME'); // the original cached element
```

Replace affected shortcut calls with explicit `of()` lookups before upgrading. This is an additional breaking change for the next major release, not a removal of the historical API.

### Dispatching on enum objects

`switch` compares enum objects with `==`, the same comparison as `Enum::is()`. Separate instances of the same class with equal properties can match. Both functions below use `AirmailWeightType` from the [AirMail example](https://github.com/gachakra/php-enumex/blob/553c95e735aa88df371a59084cadb263815aba50/examples/ClassBased/Strategies/AirmailPostage.php).

```php
use Examples\ClassBased\Strategies\AirmailWeightType;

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
use Examples\ClassBased\Strategies\AirmailWeightType;

function asiaRateWithMatch(AirmailWeightType $weight): int {
    return match (true) {
        $weight->is(AirmailWeightType::UP_TO_25_GRAMS()) => 90,
        $weight->is(AirmailWeightType::UP_TO_50_GRAMS()) => 160,
        default                                          => throw new DomainException('Unsupported airmail weight ' . $weight->name()),
    };
}
```

### Wrapping a native enum

An `Enum` subclass can wrap a native backed enum for callers that already use `Status::OPEN()` or `Status::elements()`. Define the backing values in the native enum and reference them in the class constants. The wrapper can keep the case names expected by existing callers and provide conversions in both directions.

```php
use Notonza\PhpEnumEx\ClassBased\Enum;

enum NativeStatus: string {
    case Open   = 'open';
    case Closed = 'closed';
}

/**
 * @method static self OPEN()
 * @method static self CLOSED()
 */
final class Status extends Enum {
    private const string OPEN   = NativeStatus::Open->value;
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

### Combine class-based enums with your own traits

The original class-based `Enum` can also use an application-defined trait that builds on its `values()` method. For example, `JoinsEnumValues` formats value lists for API filters or export configuration, just as in the native enum example.

```php
final class ShipmentStatus extends Enum {
    use JoinsEnumValues;

    private const string UNSPECIFIED = '';
    private const string PENDING     = '0';
    private const string SHIPPED     = '1';
    private const string DELIVERED   = '2';
}

ShipmentStatus::joinValues();                    // ',0,1,2'
ShipmentStatus::joinValues(';', skipEmpty: true); // '0;1;2'
```

Unlike native backed enums, class-based enums also support boolean, float, and null values. This example converts scalar values and null to strings using PHP's normal string conversion rules; `skipEmpty` excludes only the original empty string, not other falsy values such as `0` or `'0'`. The output format is application-specific, not a reversible encoding.

See [UseTrait / JoinsEnumValues](https://github.com/gachakra/php-enumex/blob/553c95e735aa88df371a59084cadb263815aba50/examples/ClassBased/UseTrait/JoinsEnumValues.php) and the [native enum counterpart](https://github.com/gachakra/php-enumex/blob/553c95e735aa88df371a59084cadb263815aba50/examples/NativeTraits/UseTrait/JoinsEnumValues.php). Both are example traits, not library APIs.

### Share an empty case through inheritance

Optional form fields sometimes represent an unselected option as either `null` or an empty string. A common application-defined base class, `StringEnumWithEmptyValue`, can normalize these two inputs and share an empty case across several string-valued class-based enums.

```php
use Examples\ClassBased\Inheritance\ContactChannel;
use Examples\ClassBased\Inheritance\DeliveryWindow;

ContactChannel::fromNullableString(null)->isEmpty(); // true
ContactChannel::fromNullableString('email')->isNotEmpty(); // true
DeliveryWindow::fromNullableString('0')->isNotEmpty(); // true
```

The base declares `EMPTY` as a final protected string constant so it is inherited and cannot be redefined. Its nullable factory accepts `mixed` so that it can reject non-string, non-null inputs with `TypeError` before PHP can coerce them, even when the caller uses weak typing. It normalizes null to the empty string and uses late static binding to return the concrete subclass. Unknown non-empty strings still fail the normal strict lookup; they are not silently replaced by the empty case. Use this pattern only for string-valued enums where the application explicitly treats null and an empty string as equivalent.

See [Inheritance / StringEnumWithEmptyValue](https://github.com/gachakra/php-enumex/blob/553c95e735aa88df371a59084cadb263815aba50/examples/ClassBased/Inheritance/StringEnumWithEmptyValue.php). This is an application-specific example, not a library API.

## Requirements and quick start

See the main README for [PHP requirements, installation and local development](README.md#requirements-and-installation) and [running examples in Docker](README.md#running-examples-in-docker).

From a Git checkout with dependencies installed, run the following class-based examples with assertions enabled. The examples and Docker files are not included in Composer dist archives.

## Class-based enum examples

In a Git checkout, the class-based enum examples are grouped under `examples/ClassBased/`. The sample links above point to a fixed GitHub source revision. Run the examples from that checkout, not from the installed Composer dist archive:

```bash
php -d zend.assertions=1 examples/ClassBased/Attributes/Continent.php
php -d zend.assertions=1 examples/ClassBased/BasicMethods/Continent.php
php -d zend.assertions=1 examples/ClassBased/BasicMethods/ByteUnit.php
php -d zend.assertions=1 examples/ClassBased/Inheritance/HotelPriceTable.php
php -d zend.assertions=1 examples/ClassBased/Inheritance/FilePermission.php
php -d zend.assertions=1 examples/ClassBased/Inheritance/StringEnumWithEmptyValue.php
php -d zend.assertions=1 examples/ClassBased/Properties/Continent.php
php -d zend.assertions=1 examples/ClassBased/Strategies/AirmailPostage.php
php -d zend.assertions=1 examples/ClassBased/UseTrait/JoinsEnumValues.php
```

Run each example independently.
