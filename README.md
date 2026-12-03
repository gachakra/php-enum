# PHP EnumEx

[![Latest Stable Version](https://img.shields.io/packagist/v/notonza/php-enumex)](https://packagist.org/packages/notonza/php-enumex)

**Same enum, different behavior.**

EnumEx (pronounced "enum-E-X", or simply "enum-ex") stands for **Enum Extension**, bringing extra flexibility and expressiveness to PHP enums.

Native enum extensions, collections, composites, reusable enum traits, and [class-based enums](README-ClassBased.md) for PHP >= 8.4.

```php
use Notonza\PhpEnumEx\Extension\Case\EnumCase;
use Notonza\PhpEnumEx\Extension\Collection\EnumCollection;

enum ByteUnit: int {
    case BYTE     = 1;
    case KIBIBYTE = 1 << 10;
    case MEBIBYTE = 1 << 20;
    case GIBIBYTE = 1 << 30;
}

/** @extends EnumCase<ByteUnit> */
final readonly class ByteUnitDecimal extends EnumCase {

    public static function from(ByteUnit $unit): self {
        return new self($unit);
    }

    public function format(): string {
        return number_format($this->unwrap()->value);
    }
}

/** @extends EnumCase<ByteUnit> */
final readonly class ByteUnitHex extends EnumCase {

    public static function from(ByteUnit $unit): self {
        return new self($unit);
    }

    public function format(): string {
        return '0x' . strtoupper(dechex($this->unwrap()->value));
    }
}

$units = EnumCollection::of(ByteUnit::class);

$decimal = $units->wrapCasesAs(ByteUnitDecimal::from(...));
$hex     = $units->wrapCasesAs(ByteUnitHex::from(...));

$decimal->fromName('MEBIBYTE')->format(); // '1,048,576'
$hex->fromName('MEBIBYTE')->format();     // '0x100000'
$units->fromName('MEBIBYTE')->value();   // 1048576
```

```php
use Notonza\PhpEnumEx\Extension\Case\EnumCase;
use Notonza\PhpEnumEx\Extension\Collection\EnumCollection;

enum FilePermission: int {
    case READ    = 1 << 0;
    case WRITE   = 1 << 1;
    case EXECUTE = 1 << 2;
}

/** @extends EnumCase<FilePermission> */
final readonly class PermissionCheck extends EnumCase {

    public function __construct(
        FilePermission $permission,
        private int    $mask,
    ) {
        parent::__construct($permission);
    }

    public function isGranted(): bool {
        $flag = $this->unwrap()->value;

        return ($this->mask & $flag) === $flag;
    }
}

$mask = FilePermission::READ->value
      | FilePermission::WRITE->value;

$checks = EnumCollection::of(FilePermission::class)
    ->wrapCasesAs(
        fn (FilePermission $case)
            => new PermissionCheck($case, $mask),
    );

$granted = $checks->filter(fn (PermissionCheck $case): bool => $case->isGranted());
$denied  = $checks->reject(fn (PermissionCheck $case): bool => $case->isGranted());

array_keys($granted); // ['READ', 'WRITE']
array_keys($denied);  // ['EXECUTE']
```

## Core native enum abstractions

EnumEx currently provides three complementary abstractions for working with native enums without changing their definitions.

**Case** — [`EnumCase`](#native-enum-extensions)

Extend a single native enum case with context-specific behavior or additional state while preserving its identity.

```mermaid
---
config:
  flowchart:
    rankSpacing: 110
    nodeSpacing: 20
    padding: 7
    diagramPadding: 5
  themeVariables:
    fontSize: 12px
---
flowchart LR
    subgraph CaseBox[" "]
        direction LR
        A("A")
    end

    subgraph Relationship[" "]
        direction TB
        EC["EnumCase"] -->|wraps| Paid("OrderStatus::Paid")
    end

    CaseBox ~~~~~~~~~~~ Relationship

    style CaseBox fill:transparent,stroke:#64748b,stroke-width:2px,rx:12,ry:12
    style Relationship fill:transparent,stroke:transparent
    classDef native fill:#0d948820,stroke:#0d9488,stroke-width:1.5px
    class A,Paid native
    classDef compact font-size:12px
    class A,Paid,EC compact
```

*Wraps one native case.*

**Collection** — [`EnumCollection`](#native-enum-collections)

Work with all declared cases of one native enum, optionally applying a shared wrapper factory for context-specific behavior.

```mermaid
flowchart LR
    subgraph CollectionBox[" "]
        direction LR
        A("A") ~~~ B("B") ~~~ C("C")
    end

    subgraph Relationship[" "]
        direction TB
        subgraph Cases[" "]
            direction LR
            Paid("OrderStatus::Paid") ~~~ Pending("OrderStatus::Pending") ~~~ Cancelled("OrderStatus::Cancelled")
        end
        COL["EnumCollection"] -->|represents all declared cases of one enum| Cases
    end

    CollectionBox ~~~ Relationship

    style CollectionBox fill:transparent,stroke:#64748b,stroke-width:2px,stroke-dasharray:5 4,rx:12,ry:12
    style Relationship fill:transparent,stroke:transparent
    style Cases fill:transparent,stroke:#64748b,stroke-dasharray:5 4
    classDef native fill:#0d948820,stroke:#0d9488,stroke-width:1.5px
    class A,B,C,Paid,Pending,Cancelled native
```

*Represents all declared cases of one enum.*

**Composite** — [`EnumComposite`](#native-enum-composites)

Compose multiple native enum cases, potentially from different enum types, into one structured value with explicit order and duplicate policies.

```mermaid
flowchart LR
    subgraph CompositeBox[" "]
        direction LR
        A1("A") ~~~ X("X") ~~~ A2("A")
    end

    subgraph Relationship[" "]
        direction TB
        subgraph Cases[" "]
            direction LR
            Paid1("OrderStatus::Paid") ~~~ Admin("UserRole::Admin") ~~~ Paid2("OrderStatus::Paid")
        end
        COMP["EnumComposite"] -->|retains| Cases
    end

    CompositeBox ~~~ Relationship

    style CompositeBox fill:transparent,stroke:#64748b,stroke-width:2px,rx:12,ry:12
    style Relationship fill:transparent,stroke:transparent
    style Cases fill:transparent,stroke:#64748b
    classDef native fill:#0d948820,stroke:#0d9488,stroke-width:1.5px
    classDef other fill:#6366f120,stroke:#6366f1,stroke-width:1.5px
    class A1,A2,Paid1,Paid2 native
    class X,Admin other
```

*Retains a sequence of native cases.*

The left diagrams show abstract structure; the right diagrams give concrete examples. For illustration, A, B and C represent the Paid, Pending and Cancelled cases of a three-case OrderStatus enum; X represents UserRole::Admin. This illustrative enum is independent of the examples below. The repeated A represents two occurrences of the same native case, not two different cases.

## Table of contents

- [Requirements and installation](#requirements-and-installation)
- [Choosing an approach](#choosing-an-approach)
- [Working with enums regardless of their type](#working-with-enums-regardless-of-their-type)
- [Useful patterns](#useful-patterns)
  - [1. Presentation and context-specific behavior](#1-presentation-and-context-specific-behavior)
    - [Byte units: same enum, different formatting](#byte-units-same-enum-different-formatting)
    - [Formatting monetary amounts](#formatting-monetary-amounts)
  - [2. Extend an enum from a third-party library](#2-extend-an-enum-from-a-third-party-library)
  - [3. Share and specialize behavior through inheritance](#3-share-and-specialize-behavior-through-inheritance)
  - [4. Strategy: vary behavior without changing the enum](#4-strategy-vary-behavior-without-changing-the-enum)
  - [5. Reuse and combine existing behaviors](#5-reuse-and-combine-existing-behaviors)
  - [6. Decisions based on combinations of enum cases](#6-decisions-based-on-combinations-of-enum-cases)
  - [7. File permissions: same enum, different context](#7-file-permissions-same-enum-different-context)
- [Native Enum Extensions](#native-enum-extensions)
  - [Extension contract](#extension-contract)
- [Composing Enum Extensions](#composing-enum-extensions)
- [Native Enum Collections](#native-enum-collections)
  - [Mapping Operations](#mapping-operations)
  - [Qualified names and information](#qualified-names-and-information)
  - [Selection Operations](#selection-operations)
- [Native Enum Composites](#native-enum-composites)
  - [Representing sequences of enum cases](#representing-sequences-of-enum-cases)
  - [Order and duplicate policies](#order-and-duplicate-policies)
  - [Structural equality](#structural-equality)
  - [Membership and access](#membership-and-access)
  - [Domain-specific composites](#domain-specific-composites)
- [Native Enum Traits](#native-enum-traits)
  - [Working with bit flags](#working-with-bit-flags)
  - [Combine library traits with your own traits](#combine-library-traits-with-your-own-traits)
- [Running the native enum examples](#running-the-native-enum-examples)
- [Running examples in Docker](#running-examples-in-docker)
- [Class-based Enums](#class-based-enums)
- [Background](#background)

## Requirements and installation

The Composer package is `notonza/php-enumex` (formerly `gachakra/php-enum`). Its PSR-4 root namespace is `Notonza\PhpEnumEx`.

The library requires PHP `^8.4`. Development and testing require PHP 8.4.1 or later within that range because of the PHPUnit version in `composer.lock`.

This README documents the v3 API. The native extension namespaces and mapping and qualified-formatting APIs include breaking changes from v2. To install the v3 release:

```bash
composer require notonza/php-enumex:^3.0
```

For applications remaining on v2, use the [v2.0.0 README](https://github.com/gachakra/php-enumex/blob/v2.0.0/README.md) and the corresponding Composer constraint (`^2.0`).

For local development from a Git checkout:

```bash
composer install
vendor/bin/phpunit
```

The public APIs are organized by approach:

| Namespace | Purpose |
| --- | --- |
| `Notonza\PhpEnumEx\Extension\Case` | `EnumCase` |
| `Notonza\PhpEnumEx\Extension\Collection` | `EnumCollection` |
| `Notonza\PhpEnumEx\Extension\Composite` | `EnumComposite`, `EnumCompositeBuilder`, `CompositeOrder`, and `CompositeDuplicates` |
| `Notonza\PhpEnumEx\EnumTraits` | `EnumMethods` and `EnumCollections` |
| `Notonza\PhpEnumEx\ClassBased` | Original class-based Enum and its exceptions |

The `Internal` namespace is not a public API.

**Migration from v2:** move imports of `Notonza\PhpEnumEx\EnumCase` to `Notonza\PhpEnumEx\Extension\Case\EnumCase` and `Notonza\PhpEnumEx\EnumCollection` to `Notonza\PhpEnumEx\Extension\Collection\EnumCollection`. The composite types are new in v3. Update fully qualified type references, PHPDoc, and configuration containing class names as well. The class names, PSR-4 root, EnumTraits and ClassBased namespaces remain unchanged. No legacy namespace aliases are provided. If an application persists PHP objects or class names containing the old namespaces, handle that migration explicitly.

## Choosing an approach

| Approach | When to use it |
| --- | --- |
| Native enum | The default for a fixed set of domain values and intrinsic domain behavior. |
| `EnumCase` | Add behavior outside an enum, reuse behavior through inheritance, or carry additional state. |
| `EnumCollection` | Work with every case of an enum, optionally with a context-specific wrapper factory. |
| `EnumComposite` | Represent several native cases as a single structured value with explicit comparison and duplicate policies. |
| Native enum traits | Add common collection, comparison, and debugging operations to enums you own. |
| Class-based `Enum` | Maintain existing integrations or model enum-like constant sets that can be extended or overridden through inheritance. |

## Working with enums regardless of their type

EnumEx lets you work with both pure enums (`UnitEnum` only) and backed enums (`BackedEnum`) through the same API, without having to distinguish between them.

For example, given a pure Direction enum with North and a string-backed Currency enum with JPY = 'JPY':

```php
use Notonza\PhpEnumEx\Extension\Case\EnumCase;

EnumCase::of(Direction::North)->value(); // 'North' (UnitEnum only)
EnumCase::of(Currency::JPY)->value();    // 'JPY' (BackedEnum)
```

A pure case's logical value is its name; a backed case's logical value is its original int or string backing value. The default string conversion uses the logical value. EnumCollection and the EnumCollections trait share the logical-value, lookup, and selection contracts. Native operations such as from() and tryFrom() remain specific to backed enums; the original native type is preserved.

## Useful patterns

These examples are organized around application needs rather than library types. The following API sections explain how the underlying abstractions work.

### 1. Presentation and context-specific behavior

Keep presentation concerns out of the domain layer. An order status is a domain concept, but its display label, color, icon, and localization are presentation concerns. Adding them directly to the domain enum would couple it to the needs of the UI. An extension keeps those responsibilities separate without changing the original enum.

The wrapper can also carry context such as a locale, which native enum cases cannot store as instance properties. The same enum can have separate wrappers for UI labels, colors, or other contexts without accumulating unrelated methods in its definition.

```mermaid
flowchart LR
    JA["OrderStatusPresentation<br/>locale: ja"] -->|wraps| P["OrderStatus::Paid"]
    EN["OrderStatusPresentation<br/>locale: en"] -->|wraps| P
    JA -->|label| J["支払い済み"]
    EN -->|label| E["Paid"]
```

```php
use Notonza\PhpEnumEx\Extension\Case\EnumCase;
use Notonza\PhpEnumEx\Extension\Collection\EnumCollection;

enum OrderStatus {
    case Pending;
    case Paid;
}

/** @extends EnumCase<OrderStatus> */
final readonly class OrderStatusPresentation extends EnumCase {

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
```

Use the same native case with different presentation contexts:

```php
$status = OrderStatus::Paid;

$ja = new OrderStatusPresentation($status, 'ja');
$en = new OrderStatusPresentation($status, 'en');

$ja->label(); // 支払い済み
$en->label(); // Paid

$ja->unwrap() === $status; // true
$ja->is($en); // true: both wrap the same native case
```

The same context-specific behavior can be applied to a collection:

```php
$statuses = EnumCollection::of(OrderStatus::class);

$japanese = $statuses->wrapCasesAs(
    fn (OrderStatus $case)
        => new OrderStatusPresentation($case, 'ja'),
);
$english = $statuses->wrapCasesAs(
    fn (OrderStatus $case)
        => new OrderStatusPresentation($case, 'en'),
);

$japanese->fromName('Paid')->label(); // '支払い済み'
$english->fromName('Paid')->label();  // 'Paid'

$japanese->fromName('Paid')->is(
    $english->fromName('Paid'),
); // true

$statuses->fromValue('Paid')->value(); // 'Paid'
```

See [Presentation / OrderStatus](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Presentation/OrderStatus.php).

#### Byte units: same enum, different formatting

Keep the original native enum unchanged. Bit shifts define exact powers of two; independent wrappers provide decimal and hexadecimal behavior. The decimal wrapper also exposes the byte count, decimal digit count, and conversion to kilobytes.

```php
use Notonza\PhpEnumEx\Extension\Case\EnumCase;
use Notonza\PhpEnumEx\Extension\Collection\EnumCollection;

enum ByteUnit: int {
    case BYTE     = 1;
    case KIBIBYTE = 1 << 10;
    case MEBIBYTE = 1 << 20;
    case GIBIBYTE = 1 << 30;
}

/** @extends EnumCase<ByteUnit> */
final readonly class ByteUnitDecimal extends EnumCase {

    public static function from(ByteUnit $unit): self {
        return new self($unit);
    }

    public function bytes(): int {
        return $this->unwrap()->value;
    }

    public function format(): string {
        return number_format($this->bytes());
    }

    public function digits(): int {
        return strlen((string) $this->bytes());
    }

    public function toKilobytes(): float {
        return $this->bytes() / 1000;
    }
}

/** @extends EnumCase<ByteUnit> */
final readonly class ByteUnitHex extends EnumCase {

    public static function from(ByteUnit $unit): self {
        return new self($unit);
    }

    public function format(): string {
        return '0x' . strtoupper(dechex($this->unwrap()->value));
    }
}
```

`EnumCollection::of()` selects the native enum. `wrapCasesAs()` selects how its cases are wrapped, returning a new collection without changing the original.

```php
$units = EnumCollection::of(ByteUnit::class);

$decimal = $units->wrapCasesAs(ByteUnitDecimal::from(...));
$hex     = $units->wrapCasesAs(ByteUnitHex::from(...));

$decimal->fromName('MEBIBYTE')->format(); // '1,048,576'
$hex->fromName('MEBIBYTE')->format();     // '0x100000'
$units->fromName('MEBIBYTE')->value();   // 1048576

$unit = $decimal->fromName('MEBIBYTE');
$unit->bytes();       // 1048576
$unit->digits();      // 7
$unit->toKilobytes(); // 1048.576

$decimal->fromName('MEBIBYTE')->is($hex->fromName('MEBIBYTE')); // true
```

See [ByteUnit](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Backed/ByteUnit.php). The decimal grouping and hexadecimal formatting are illustrative. `toKilobytes()` uses decimal kilobytes (1 kB = 1000 bytes), not kibibytes (1 KiB = 1024 bytes).

#### Formatting monetary amounts

Currency formatting is another presentation concern. A string-backed currency enum can retain its logical value while a wrapper supplies a display convention.

```php
use Notonza\PhpEnumEx\Extension\Case\EnumCase;

enum Currency: string {
    case JPY = 'JPY';
    case USD = 'USD';
    case EUR = 'EUR';
}

/** @extends EnumCase<Currency> */
final readonly class CurrencyFormatter extends EnumCase {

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

    public function format(int|float $amount, bool $grouping = true): string {
        $decimals = match ($this->unwrap()) {
            Currency::JPY                => 0,
            Currency::USD, Currency::EUR => 2,
        };

        return $this->symbol() . number_format($amount, $decimals, '.', $grouping ? ',' : '');
    }
}

$currency = CurrencyFormatter::from(Currency::JPY);

$currency->value(); // 'JPY'
$currency->symbol(); // '¥'
$currency->format(1234); // '¥1,234'
$currency->format(1234, grouping: false); // '¥1234'

CurrencyFormatter::from(Currency::USD)->format(1234.5); // '$1,234.50'
CurrencyFormatter::from(Currency::USD)->format(1234.5, grouping: false); // '$1234.50'
CurrencyFormatter::from(Currency::EUR)->format(1234.5); // '€1,234.50'
```

The formatter applies the currency's usual number of decimal places with a fixed display convention. Digit grouping is enabled by default and can be disabled with `grouping: false`. It is not locale-aware and does not perform currency conversion.

See [Backed / Currency](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Backed/Currency.php).

The [byte unit example](#byte-units-same-enum-different-formatting) above uses the same extension mechanism with integer backing values.

### 2. Extend an enum from a third-party library

Suppose a vendor SDK exposes a `PaymentStatus` enum. Application-specific policies can be added without modifying the SDK or wrapping its values in a second enum definition.

```php
use Notonza\PhpEnumEx\Extension\Case\EnumCase;
use Examples\NativeExtension\External\Vendor\PaymentStatus;

/** @extends EnumCase<PaymentStatus> */
final readonly class PaymentStatusPolicy extends EnumCase {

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

The example simulates a vendor SDK; replace the imported enum with the actual vendor type in an application. See [External / PaymentStatus](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/External/PaymentStatus.php).

### 3. Share and specialize behavior through inheritance

Native enums cannot inherit from other enums or classes. Extension classes can share implementation through an abstract parent and specialize it for distinct enum types.

```php
use Notonza\PhpEnumEx\Extension\Case\EnumCase;

/**
 * @template TCase of BackedEnum
 * @extends EnumCase<TCase>
 */
abstract readonly class PermissionPolicy extends EnumCase {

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

See [Inheritance / Permission](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Inheritance/Permission.php).

### 4. Strategy: vary behavior without changing the enum

Use a single native enum for weight categories and choose a strategy according to the destination. Each strategy receives the same type of enum case but supplies a different implementation. This example fixes the strategy constructor so the inherited factory can safely instantiate every subclass. If strategies require different constructor arguments, define factories in their concrete classes instead.

```mermaid
classDiagram
    class AirmailWeight {
        <<enumeration>>
        UpTo25Grams
        UpTo50Grams
    }
    class EnumCase
    class AirmailRateStrategy {
        <<abstract>>
        +postage() int
    }
    class AsiaAirmailRate {
        +postage() int
    }
    class EuropeAirmailRate {
        +postage() int
    }

    EnumCase <|-- AirmailRateStrategy
    AirmailRateStrategy <|-- AsiaAirmailRate
    AirmailRateStrategy <|-- EuropeAirmailRate
    AirmailRateStrategy --> AirmailWeight : wraps one case of
```

```php
use Notonza\PhpEnumEx\Extension\Case\EnumCase;

enum AirmailWeight: int {
    case UpTo25Grams = 25;
    case UpTo50Grams = 50;
}

/** @extends EnumCase<AirmailWeight> */
abstract readonly class AirmailRateStrategy extends EnumCase {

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

A business function can depend on the shared strategy type instead of selecting a destination itself. With a fixed origin, the concrete strategy determines the destination region, while the enum case determines the weight category.

```php
function calculatePostage(AirmailRateStrategy $rate): int {
    return $rate->postage();
}

$weight = AirmailWeight::UpTo25Grams;

calculatePostage(AsiaAirmailRate::from($weight)); // 90
calculatePostage(EuropeAirmailRate::from($weight)); // 110
```

Use the same strategies across a collection:

```php
use Notonza\PhpEnumEx\Extension\Collection\EnumCollection;

$weights = EnumCollection::of(AirmailWeight::class);

$asia   = $weights->wrapCasesAs(AsiaAirmailRate::from(...));
$europe = $weights->wrapCasesAs(EuropeAirmailRate::from(...));

calculatePostage($asia->fromValue(25)); // 90
calculatePostage($europe->fromValue(25)); // 110

$affordable = fn (AirmailRateStrategy $rate): bool
    => $rate->postage() <= 100;

array_keys($asia->filter($affordable)); // ['UpTo25Grams']
array_keys($europe->filter($affordable)); // []
```

The concrete strategies above are selected explicitly for illustration. In an application, configuration or runtime context can determine the strategy through a factory, a resolver, or a dependency injection container. The collection does not need to know how that choice was made.

For example, an application-defined resolver can return a factory, a strategy class, or a native enum case. The following are independent usage examples based on the linked implementation. The resolver implementations are omitted here; each approach has its own executable example linked below. They share the enum, strategies and business function from [AirmailPostage.php](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Strategies/AirmailPostage.php).

Resolve a factory (a typed Closure) and pass it directly to the collection ([AirmailPostageByFactory.php](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Strategies/AirmailPostageByFactory.php)):

```php
$destination = 'asia'; // Selected by application configuration or runtime context.

$rateFactory = AirmailRateFactory::resolve($destination); // returns Closure

$rates = EnumCollection::of(AirmailWeight::class)
    ->wrapCasesAs($rateFactory);

calculatePostage($rates->fromValue(25)); // 90 (for $destination = 'asia')
```

Alternatively, resolve a strategy type (a class-string) and turn its factory method into a Closure ([AirmailPostageByType.php](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Strategies/AirmailPostageByType.php)):

```php
$rateType = AirmailRate::resolve($destination); // returns class-string

$rates = EnumCollection::of(AirmailWeight::class)
    ->wrapCasesAs($rateType::from(...));

calculatePostage($rates->fromValue(25)); // 90 (for $destination = 'asia')
```

Or resolve a native enum case that provides a strategy factory method ([AirmailPostageByEnum.php](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Strategies/AirmailPostageByEnum.php)):

```php
$region = AirmailRegion::resolve($destination); // returns enum

$rates = EnumCollection::of(AirmailWeight::class)
    ->wrapCasesAs($region->rate(...));

calculatePostage($rates->fromValue(25)); // 90 (for $destination = 'asia')
```

All three approaches separate strategy selection from business logic. A factory can also capture additional configuration or dependencies when constructing wrappers. The enum-based approach lets one native enum determine the behavior of another. `AirmailRateFactory`, `AirmailRate` and `AirmailRegion` are application-defined examples, not EnumEx APIs.

The original enum remains unchanged. New strategies can be added without modifying its definition or existing strategies. The rates are illustrative, not current postal rates. The complete example also includes an Africa strategy. See [Strategies / AirmailPostage](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Strategies/AirmailPostage.php).

### 5. Reuse and combine existing behaviors

Suppose a localized order-status label already exists, and a badge needs that label together with a badge-specific color. Rather than duplicating translation logic or inheriting from the presentation class, retain the existing presentation object and delegate its behavior.

```php
$presentation = new OrderStatusPresentation(OrderStatus::Paid, 'ja');
$badge = new OrderStatusBadge($presentation);

$badge->label(); // '支払い済み'
$badge->color(); // 'green'
$badge->is($presentation); // true
```

The existing extension is reused without changing native case identity. See [Composing Enum Extensions](#composing-enum-extensions) for the implementation.

### 6. Decisions based on combinations of enum cases

Some business rules depend on several independent enumerated conditions. For example, a cancellation policy may depend on both order status and user role. The rules can be expressed as a decision table:

| Order status | Admin | Guest |
| --- | --- | --- |
| Pending | Allowed | Allowed |
| Paid | Allowed | Denied |

```php
$admin = new OrderStatusPolicy(OrderStatus::Paid, UserRole::Admin);
$guest = new OrderStatusPolicy(OrderStatus::Paid, UserRole::Guest);

$admin->canCancel(); // true
$guest->canCancel(); // false
$admin->equals($guest); // false
```

A native enum method or a policy service is sufficient when only the predicate is needed. A composite is useful when the combination itself must also be carried, compared, or inspected as one value. EnumComposite represents one combination, not the decision table itself. See [Domain-specific composites](#domain-specific-composites) for the implementation.

### 7. File permissions: same enum, different context

A bit flag occupies one bit. Combine flags into an integer mask and give each wrapper the mask for its context, without changing the original enum.

```php
use Notonza\PhpEnumEx\Extension\Case\EnumCase;
use Notonza\PhpEnumEx\Extension\Collection\EnumCollection;

enum FilePermission: int {
    case READ    = 1 << 0;
    case WRITE   = 1 << 1;
    case EXECUTE = 1 << 2;
}

/** @extends EnumCase<FilePermission> */
final readonly class PermissionCheck extends EnumCase {

    public function __construct(
        FilePermission $permission,
        private int    $mask,
    ) {
        parent::__construct($permission);
    }

    public function isGranted(): bool {
        $flag = $this->unwrap()->value;

        return ($this->mask & $flag) === $flag;
    }
}
```

Use `filter()` and `reject()` to select granted and denied permissions:

```php
$mask = FilePermission::READ->value
      | FilePermission::WRITE->value;

$permissions = EnumCollection::of(FilePermission::class);
$checks = $permissions->wrapCasesAs(
    fn (FilePermission $case)
        => new PermissionCheck($case, $mask),
);

$granted = $checks->filter(
    fn (PermissionCheck $case): bool
        => $case->isGranted(),
);

$denied = $checks->reject(
    fn (PermissionCheck $case): bool
        => $case->isGranted(),
);

array_keys($granted); // ['READ', 'WRITE']
array_keys($denied);  // ['EXECUTE']

$guest = $permissions->wrapCasesAs(
    fn (FilePermission $case)
        => new PermissionCheck($case, FilePermission::READ->value),
);

$checks->fromName('WRITE')->isGranted(); // true
$guest->fromName('WRITE')->isGranted();  // false
$checks->fromName('WRITE')->is($guest->fromName('WRITE')); // true
```

The original native case remains the same, even when different masks produce different results. The mask is an integer, not an enum case; unknown bits do not create cases. This is an illustrative bit-flag example, not a complete authorization policy.

See [FilePermission](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Collections/FilePermission.php), the [trait variant](#working-with-bit-flags) and the [class-based inheritance variant](README-ClassBased.md#extend-bit-flags-through-inheritance).

## Native Enum Extensions

Prefer native PHP enums for new domain types. Keep behavior intrinsic to the domain in the enum itself when appropriate. Use `EnumCase` when the behavior belongs outside that enum or needs a class-based extension mechanism.

For a simple method that naturally belongs to an enum you control, prefer an ordinary native enum method. A stateless helper or service may also be simpler than a wrapper when object state, inheritance, and instance-style APIs are not needed.

### Extension contract

- Extensions wrap a native case; they are not themselves `UnitEnum` or `BackedEnum`.
- Concrete extensions should accept the specific enum type in a constructor or factory, and declare the generic type with `@extends EnumCase<YourEnum>`.
- A subclass overriding the constructor must call `parent::__construct()` with the wrapped case. Readonly subclasses may add their own initialized readonly state. If the parent constructor is omitted, case access throws `LogicException`. Readonly does not enforce deep immutability of additional objects.
- `unwrap()` returns the original case. `is()` and `isNot()` compare native case identity, even across different extension classes; additional wrapper state is ignored. Wrapper object identity is not guaranteed.
- `qualifiedName()` uses the native enum class and case name. `qualifiedInfo()` adds the exported backing value for backed cases; pure cases show only the qualified name.
- `EnumCase::of($case)` creates a standard wrapper for any native case. `value()` always returns an int or string; `__toString()` may be overridden for presentation without changing logical values or identity.
- Choose domain names for native enums and role-specific names for wrappers, e.g. `OrderStatus` and `OrderStatusPresentation`, or `AirmailWeight` and `AirmailRateStrategy`.

## Composing Enum Extensions

An EnumCase extension can retain another extension and reuse its behavior through delegation. This does not require any additional library API. Reuse the OrderStatus and OrderStatusPresentation definitions from the [presentation example](#1-presentation-and-context-specific-behavior).

```mermaid
flowchart TD
    B["OrderStatusBadge"]
    P["OrderStatusPresentation"]
    S["OrderStatus::Paid"]

    B -->|retains and delegates label to| P
    B -->|wraps| S
    P -->|wraps| S
    B -->|color| C["green"]
    P -->|label| L["支払い済み"]
```

```php
/** @extends EnumCase<OrderStatus> */
final readonly class OrderStatusBadge extends EnumCase {

    public function __construct(
        private OrderStatusPresentation $presentation,
    ) {
        parent::__construct($presentation->unwrap());
    }

    public function label(): string {
        return $this->presentation->label();
    }

    public function color(): string {
        return match ($this->unwrap()) {
            OrderStatus::Pending => 'gray',
            OrderStatus::Paid    => 'green',
        };
    }
}

$presentation = new OrderStatusPresentation(OrderStatus::Paid, 'ja');

$badge = new OrderStatusBadge($presentation);

$badge->label(); // '支払い済み'
$badge->color(); // 'green'

$badge->is($presentation);    // true
$badge->is(OrderStatus::Paid); // true
```

The badge retains the presentation object, delegates its localized label and supplies its own color policy. The original native case remains the identity of both extensions. Additional context and wrapper class do not participate in is(). This is explicit composition and delegation, not an automatic wrapper-flattening mechanism.

Rewrapping a case through unwrap() alone does not retain the previous wrapper. Use explicit composition when the existing extension's state or behavior must remain available.

See [Composition / OrderStatusBadge](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Composition/OrderStatusBadge.php) for the runnable example, including additional statuses and locale checks.

This combines behaviors around one native case. [Native Enum Composites](#native-enum-composites), in contrast, represent multiple native cases as a single structured value.

## Native Enum Collections

Use `EnumCollection` when you want collection operations on an enum without modifying its definition. The default collection creates standard `EnumCase` wrappers; custom factories preserve the concrete wrapper type in PHPDoc-aware static analysis.

Continuing the [presentation example](#1-presentation-and-context-specific-behavior), the same collections also support lookup, iteration and other collection operations:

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

- `of()` selects the enum type; `wrapCasesAs()` returns a new standard collection with a replacement factory that receives the original native case. The default factory is `EnumCase::of(...)`. No wrapper is generated until needed, and wrappers are not cached.
- A factory must return an `EnumCase` wrapping the exact input case; non-wrapper results throw `TypeError`, different cases throw `LogicException`. Factory exceptions propagate, including in try lookups.
- `nameToElement()`, selection operations and iterators preserve declaration order and case-name keys. `foreach` and `count()` are supported. `random()` throws `ValueError` for an empty enum.
- `fromName()` / `fromValue()` throw `ValueError` for missing cases; their try variants return null for misses. Non-string names or non-int/string values throw `TypeError` even in weak mode. `has()` and `hasValue()` return false for invalid inputs. Pure logical values are case names.
- `names()`, `values()`, `count()`, `isEmpty()`, `isNotEmpty()`, `has()`, `hasValue()`, `qualifiedNames()` and `listQualifiedInfo()` do not create wrappers. `isEmpty()` checks whether the enum declares zero cases; `isNotEmpty()` is its complement. `valueToElement()` follows PHP array-key conversion rules and rejects duplicate resulting keys before invoking the factory.
- Custom readonly collection subclasses must pass an explicit typed factory to the protected parent constructor; the standard public factories create the base collection, not arbitrary subclasses.
- Compatibility note for upgrades from v2.0.0: the new final collection methods can conflict with methods already declared by custom subclasses. Rename conflicting methods before upgrading. See the mapping and qualified-formatting migration notes below, including new `isEmpty()` and `isNotEmpty()` methods.

### Mapping Operations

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

### Qualified names and information

`qualifiedName()` identifies the case by its native enum class and case name; `qualifiedInfo()` also includes the exported backing value for backed cases. These are technical, human-readable strings for diagnostics, logs and developer tools, not stable business identifiers. Pure cases use only their qualified name. Neither method prints or changes state.

```php
EnumCase::of(OrderStatus::Paid)->qualifiedName(); // e.g. 'App\\OrderStatus::Paid'
EnumCase::of(OrderStatus::Paid)->qualifiedInfo(); // e.g. 'App\\OrderStatus::Paid'
$statuses->qualifiedNames(); // list of qualified names
$statuses->listQualifiedInfo(' = '); // list of qualified information strings
```

The default delimiter is `' => '` for backed cases. Both collection operations return a list in declaration order without creating wrappers. The native traits provide the corresponding single-case and static collection operations.

**Migration from v2:** for native EnumCase and EnumMethods, replace `canonicalName()` with `qualifiedName()` and `debugOutput()` with `qualifiedInfo()`. Replace `listDebugOutput()` with `listQualifiedInfo()` on EnumCollection and EnumCollections. Replace EnumCollection's `elements()` with `nameToElement()`, and the EnumCollections trait's `elements()` / `valueToElement()` with `nameToCase()` / `valueToCase()`. EnumCollection's `valueToElement()` is unchanged. Check application-defined methods for collisions with new or renamed methods provided by the native traits and with final methods inherited from extension classes. The historical [Class-based Enum API](README-ClassBased.md#mapping-and-qualified-information-aliases) retains its original names, but new methods may conflict with subclass methods or case-insensitive constant shortcuts.

### Selection Operations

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

The same selection operations are available as static methods on the native collection trait and [Class-based Enum](README-ClassBased.md). To exclude cases using a closure, use `reject()` or `iterateReject()`, not `except()` or `iterateExcept()`.

## Native Enum Composites

`EnumComposite` represents several native enum cases as one readonly value. Unlike an EnumCase wrapper's additional context, all retained cases participate in structural comparison. Cases may belong to different enum types or repeat the same type. A composite is not a collection of every case of one enum type.

### Representing sequences of enum cases

A travel route needs both the order and the repeated occurrence of a country:

```php
use Notonza\PhpEnumEx\Extension\Composite\CompositeDuplicates;
use Notonza\PhpEnumEx\Extension\Composite\CompositeOrder;
use Notonza\PhpEnumEx\Extension\Composite\EnumComposite;

enum Country {
    case Japan;
    case France;
}

$route = EnumComposite::of(
    Country::Japan,
    Country::France,
    Country::Japan,
);

$route->unwrap(); // [Country::Japan, Country::France, Country::Japan]
$route->at(1);    // Country::France
count($route);    // 3
```

### Order and duplicate policies

The default is `CompositeOrder::Sensitive` + `CompositeDuplicates::Preserve`: order matters to `equals()`, and all occurrences are retained. Select other policies before supplying the cases:

```php
enum Requirement {
    case IdentityVerification;
    case AgeVerification;
    case AddressVerification;
}

$defaultRequirements = [
    Requirement::IdentityVerification,
    Requirement::AgeVerification,
];

$regionalRequirements = [
    Requirement::IdentityVerification,
    Requirement::AddressVerification,
];

$requirements = EnumComposite::as(
    CompositeOrder::Insensitive,
    CompositeDuplicates::Remove,
)->of(
    ...$defaultRequirements,
    ...$regionalRequirements,
);

count($requirements); // 3
$requirements->has(Requirement::AddressVerification); // true
```

When merging requirements, a repeated verification is needed only once, and the order does not affect comparison. Both order policies preserve input order in storage and iteration. Duplicate handling is a construction policy: Preserve retains occurrences, Remove retains the first occurrence of each case, and Reject throws InvalidArgumentException if a case is repeated. Duplicate detection uses native case identity, not names or backing values.

| Order | Preserve | Remove | Reject |
| --- | --- | --- | --- |
| Sensitive | Sequence | Ordered unique sequence | Ordered unique sequence (validated) |
| Insensitive | Multiset | Set | Set (validated) |

For more policy examples, see [Composite / ConstructionPolicies](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Composite/ConstructionPolicies.php): merge or validate an ordered workflow, compare package contents including quantities, and validate an unordered set of notification channels. Together with the examples above, these cover all six construction-policy combinations.

### Structural equality

`equalsExactly()` compares the retained sequence; `equalsIgnoringOrder()` compares multiplicities without order. Both ignore the construction and comparison policies. `equals()` requires the same order policy on both operands and uses the corresponding comparison. Subclass and additional state do not affect these comparisons.

For example, the same countries in a different order have the same multiplicities but are not the same sequence:

```php
$other = EnumComposite::of(
    Country::France,
    Country::Japan,
    Country::Japan,
);

$route->equalsExactly($other);       // false
$route->equalsIgnoringOrder($other); // true
$route->equals($other);              // false

$unordered = EnumComposite::as(CompositeOrder::Insensitive);
$a = $unordered->of(...$route->unwrap());
$b = $unordered->of(...$other->unwrap());

$a->equals($b); // true
```

### Membership and access

Use `has()`, `hasAll()`, and `hasAny()` to check membership. Repeated targets in hasAll() require repeated occurrences. Empty and singleton composites are supported. `isEmpty()` and `isNotEmpty()` check whether the composite itself contains any cases. `hasAll()` with no targets is true and `hasAny()` with no targets is false, regardless of whether the composite is empty. `at()` throws OutOfBoundsException for a missing zero-based index. Named variadic keys are not retained.

Native PHP serialization and deserialization are not supported yet. The final `__serialize()` and `__unserialize()` hooks throw `LogicException` for serialization and ordinary object-format restoration of EnumComposite and its subclasses. Subclasses implementing the legacy `Serializable` interface are outside the supported serialization contract: PHP can dispatch legacy `C` records directly to their `unserialize()` method, bypassing the inherited hook. Do not use this interface to persist composites. Persist the required domain data explicitly and reconstruct the composite through its normal construction API instead.

### Domain-specific composites

A subclass can name the roles of its components and add behavior. Continuing the [decision table example](#6-decisions-based-on-combinations-of-enum-cases), reuse OrderStatus from the presentation example and define UserRole:

```php
enum UserRole {
    case Admin;
    case Guest;
}

final readonly class OrderStatusPolicy extends EnumComposite {

    public function __construct(
        public OrderStatus $status,
        public UserRole    $role,
    ) {
        parent::__construct(
            CompositeOrder::Insensitive,
            CompositeDuplicates::Reject,
            $status,
            $role,
        );
    }

    public function canCancel(): bool {
        return match ([$this->status, $this->role]) {
            [OrderStatus::Pending, UserRole::Admin] => true,
            [OrderStatus::Pending, UserRole::Guest] => true,
            [OrderStatus::Paid, UserRole::Admin]    => true,
            default                                 => false,
        };
    }
}
```

Use the typed properties when the roles matter. The composite's structural comparison and membership operations remain available, and both status and role participate in equality. The standard of() and as()->of() factories always create a standard EnumComposite, not a subclass.

See [EnumComposite](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Composite/EnumComposite.php) for runnable examples, including typed subclasses, dynamic requirements and duplicate rejection.

## Native Enum Traits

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

- `EnumCollections` works with pure and backed enums. Both support `nameToCase()`, `nameToValue()`, `valueToCase()`, `valueToName()`, `names()`, `count()`, `has()`, `of()` (alias of `fromName()`), `fromName()`, `tryFromName()`, `values()`, `hasValue()`, `fromValue()`, `tryFromValue()`, `qualifiedNames()`, `filter()`, `reject()`, `only()`, `except()`, `iterate()`, `iterateFilter()`, `iterateReject()`, `iterateOnly()`, `iterateExcept()`, `random()` and `listQualifiedInfo()`.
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

### Working with bit flags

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

See [Collections / FilePermission](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeTraits/Collections/FilePermission.php) and the [class-based inheritance variant](README-ClassBased.md#extend-bit-flags-through-inheritance).

### Combine library traits with your own traits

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

## Running the native enum examples

The examples use directory-based `Examples\...` namespaces and are available in the linked source revision, not in the Composer dist archive. To run them, use a Git checkout of the corresponding version and run `composer install` first. Run each script independently with assertions enabled:

```bash
php -d zend.assertions=1 examples/NativeExtension/Presentation/OrderStatus.php
php -d zend.assertions=1 examples/NativeExtension/Composition/OrderStatusBadge.php
php -d zend.assertions=1 examples/NativeExtension/Composite/EnumComposite.php
php -d zend.assertions=1 examples/NativeExtension/Composite/ConstructionPolicies.php
php -d zend.assertions=1 examples/NativeExtension/External/PaymentStatus.php
php -d zend.assertions=1 examples/NativeExtension/Inheritance/Permission.php
php -d zend.assertions=1 examples/NativeExtension/Strategies/AirmailPostage.php
php -d zend.assertions=1 examples/NativeExtension/Strategies/AirmailPostageByFactory.php
php -d zend.assertions=1 examples/NativeExtension/Strategies/AirmailPostageByType.php
php -d zend.assertions=1 examples/NativeExtension/Strategies/AirmailPostageByEnum.php
php -d zend.assertions=1 examples/NativeExtension/Backed/Currency.php
php -d zend.assertions=1 examples/NativeExtension/Backed/ByteUnit.php
php -d zend.assertions=1 examples/NativeExtension/Collections/FilePermission.php
php -d zend.assertions=1 examples/NativeTraits/Collections/EnumCollections.php
php -d zend.assertions=1 examples/NativeTraits/Collections/FilePermission.php
php -d zend.assertions=1 examples/NativeTraits/UseTrait/JoinsEnumValues.php
```

## Running examples in Docker

From a Git checkout (not the installed Composer package):

If migrating an existing development environment, run `docker compose down --remove-orphans` with the previous Compose configuration and project name before switching to this configuration. This removes the old fixed-name containers and custom network without deleting `vendor/` or the named cache volume. If the project name changes, the old cache remains in its original project-scoped volume.

```bash
docker compose up -d --build --remove-orphans
docker compose ps -a
```

Docker is a CLI-only development environment; no HTTP service or host port is published. The `--remove-orphans` option also removes the obsolete Nginx service if you used an older checkout.

The default Compose project name is `php-enumex`. Compose manages container names and the default project network automatically. Both services use the same PHP 8.4 CLI image, tagged `php-enumex:local-${COMPOSE_PROJECT_NAME}` (by default, `php-enumex:local-php-enumex`), and mount the project directory. Use `docker compose -p <project-name>` consistently to isolate Compose resources for another checkout; separate checkouts also keep their bind-mounted `vendor/` directories separate. Compose supplies `COMPOSE_PROJECT_NAME` automatically. Docker image tags are limited to 128 characters, so the `local-` prefix leaves at most 122 characters for the project name; use `-p` to select a shorter name if necessary. Only the `composer` service builds the shared local image; the `php` service uses that image without pulling it. To build the image explicitly, run `docker compose build composer`. To apply the built image, run `docker compose up -d --no-build`. An actual change to the image may recreate the PHP container and interrupt active shell sessions.

Build provenance attestations are disabled for this local development image so that changes in attestation metadata alone do not alter the OCI index digest during otherwise unchanged cached rebuilds. The explicit `provenance: "disabled=true"` form is forwarded by the Compose 2.40.3 Bake build path, where `provenance: false` can be omitted. Use Docker Compose 2.39.3 or later for this workaround: earlier versions such as 2.39.0 accept the build provenance setting but do not forward it to Bake. This choice is limited to the local development image, not images published for distribution.

The one-shot `composer` service installs the locked development dependencies into the host project's `vendor/` directory, then exits. On a fresh startup with `docker compose up`, the `php` service waits for Composer to exit successfully and then remains available for development. The host IDE and both services see the same installed dependencies. The named `composer-cache` volume retains downloaded package data independently of the installed dependencies.

An exited Composer service with exit code 0 is expected. If installation fails during a fresh startup, the dependent PHP service does not start; inspect `docker compose logs composer`. This startup condition is not a continuous dependency health check: an already-running PHP container can remain available after a failed installation, and `docker compose restart` does not guarantee successful dependency synchronization. Use the explicit Composer command below to synchronize dependencies while PHP is running, and check its exit status before running tests.

Enter the PHP container to run examples or tests:

```bash
docker compose exec php bash

php -d zend.assertions=1 examples/NativeExtension/Presentation/OrderStatus.php
vendor/bin/phpunit
```

After switching branches, changing the lock file, or recovering from a failed installation, synchronize dependencies explicitly (also when PHP is already running):

```bash
docker compose run --rm composer
```

To deliberately update dependency versions and the lock file:

```bash
docker compose run --rm composer composer update
```

The service command can also be overridden with other Composer commands. Avoid running tests or another Composer installation while the shared `vendor/` directory is being modified. The current development image runs as root; on native Linux, files created in the bind mount may be owned by root.

Use `docker compose down` to stop and remove the development containers. The host `vendor/` directory and the named download cache persist. Removing volumes with `docker compose down -v` also removes the download cache.

GitHub Actions retains the PHP 8.4 and 8.5 test matrix and separately checks the Docker development environment: single-service build ownership, project-specific image tags, successful Composer completion, shared dependencies, matching image IDs, stable image and PHP container identity across unchanged cached rebuilds, PHPUnit, and failed installation followed by recovery.

## Class-based Enums

The original class-based `Enum` is still part of this library. See its dedicated documentation for usage and examples.

[Read the Class-based Enum documentation](README-ClassBased.md).

## Background

This library was created in 2019 for PHP 7.0 and later, when PHP did not yet have built-in enums, inspired by [this article (Japanese)](https://qiita.com/Hiraku/items/71e385b56dcaa37629fe). Beyond simply defining enumerated values, its class-based `Enum` made it possible to express enumerated types with type-specific behavior and properties that could also be extended through inheritance.

With the introduction of native enums in PHP 8.1, the language itself took on many of the roles previously fulfilled by this library.

EnumEx has since evolved to extend the possibilities of native enums rather than replace them.

Through composition with `EnumCase` and `EnumCollection`, as well as reusable traits, EnumEx makes it possible to add behavior suited to different purposes and contexts while respecting native enums.

The original [class-based Enum](README-ClassBased.md) also remains part of EnumEx, enabling forms of expression that native enums cannot provide.

I call it いーなめ
