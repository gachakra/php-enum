# php-enum

inspired from this article https://qiita.com/Hiraku/items/71e385b56dcaa37629fe (japanese)

The library requires PHP `^8.4`. Development and testing require PHP 8.4.1 or later within that range because of the PHPUnit version in `composer.lock`.

Run `composer install` and `vendor/bin/phpunit` to run the tests locally.

## Quick start to run examples
```bash
docker compose up -d --build
docker compose exec php bash

php examples/BasicMethods/Continent.php
```

## Usage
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

`switch` compares enum objects with `==`, the same comparison as `Enum::is()`. Separate instances of the same class with equal properties can match. Both functions below use `AirmailWeightType` from the [AirMail example](examples/Strategies/AirmailPostage.php).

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
