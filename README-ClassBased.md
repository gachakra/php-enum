# php-enum

Inspired by this article https://qiita.com/Hiraku/items/71e385b56dcaa37629fe (Japanese)

## Quick Start: Running Examples
```bash
docker-compose up -d --build # Build Docker images and start containers
docker exec -it php-enum_php bash # Enter the PHP container

php examples/BasicMethods/Continent.php # or another example php file
```

## Usage
### Class Definition
#### Using a Private or Protected Constructor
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

PrivateEnumChild::ELEMENT1(); // Instantiate an enum element using the internal cache
```
#### Using a Public Constructor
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

PublicEnumChild::ELEMENT1(); // Instantiate an enum element using the internal cache
new PublicEnumChild(PublicEnumChild::ELEMENT2); // Create a new enum element instance without using the internal cache
```

### Basic Methods
```php
EnumChild::ELEMENT1()->equals(EnumChild::of('ELEMENT1')); // true
EnumChild::ELEMENT1()->equals(EnumChild::fromValue('element1')); // true

EnumChild::ELEMENT1()->equals(EnumChild::elements()['ELEMENT1']); // true
EnumChild::ELEMENT1()->equals(EnumChild::valueToElement()['element1']); // true
```

---

## Current usage notes

The sections above preserve the original README as it appeared before the PHP 8.4 modernization ([historical revision](https://github.com/gachakra/php-enum/blob/e84089d4647658f8ddff102ef3fae4046c7a7919/README.md)). Only minor English corrections and Bash comment syntax fixes have been made; the original structure, examples, and command paths are retained. Use the updated commands and examples below for the current version. See the [main README](README.md) for native enum extensions and traits.

### Requirements and quick start

The library requires PHP `^8.4`. Development and testing require PHP 8.4.1 or later within that range because of the PHPUnit version in `composer.lock`.

```bash
composer install
vendor/bin/phpunit
```

```bash
docker compose up -d --build
docker compose logs -f php
```

Wait until the PHP service logs show `Composer installation complete`. On the first run, dependencies may still be installing after the container starts. Press Ctrl+C to stop following the logs (the containers remain running), then enter the PHP container and run the example:

```bash
docker compose exec php bash
php -d zend.assertions=1 examples/ClassBased/BasicMethods/Continent.php
```

The original `equals()` method remains available; `is()` is an alias. The updated README snippets below use `is()`; existing example scripts may still use `equals()`.

### When to use class-based enums

The original class-based implementation remains supported. For new code, prefer native enums unless the set of constants itself needs to be inherited or changed, or an existing integration requires the original API. For example, seasonal subclasses can add or override room-price constants (see [Inheritance / HotelPriceTable](examples/ClassBased/Inheritance/HotelPriceTable.php)). For a fixed set of rooms with different pricing behavior, native enums with separate strategies may be a better fit.

### Class Definition
#### Using a Protected Constructor

Inherit the protected constructor or define an accessible protected/public constructor. A private constructor declared in a subclass is not accessible to the base class's factories.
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

PrivateEnumChild::ELEMENT1(); // Instantiate an enum element using the internal cache
```
#### Using a Public Constructor
```php
/**
 * @method static self ELEMENT1()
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

PublicEnumChild::ELEMENT1(); // Instantiate an enum element using the internal cache
new PublicEnumChild(PublicEnumChild::ELEMENT2); // Create a new enum element instance without using the internal cache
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
