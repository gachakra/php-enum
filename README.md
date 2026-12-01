# php-enum

inspired from this article https://qiita.com/Hiraku/items/71e385b56dcaa37629fe (japanese)

Requires PHP 8.4 or later in the PHP 8 series. Run `composer install` and `vendor/bin/phpunit` to run the tests locally.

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
EnumChild::ELEMENT1()->equals(EnumChild::of('ELEMENT1')); // true
EnumChild::ELEMENT1()->equals(EnumChild::fromValue('element1')); // true

EnumChild::ELEMENT1()->equals(EnumChild::elements()['ELEMENT1']); // true
EnumChild::ELEMENT1()->equals(EnumChild::valueToElement()['element1']); // true
```

`filter()` accepts a closure or an array of enum elements and values. It preserves the constant names as keys and compares raw values strictly.

```php
PublicEnumChild::filter(fn (PublicEnumChild $element): bool => $element->is(PublicEnumChild::ELEMENT1()));
PublicEnumChild::filter(['element1', PublicEnumChild::ELEMENT2()]);
```
