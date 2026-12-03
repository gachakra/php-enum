# EnumCase

[Documentation index](../README.md) · [Main README](../../README.md)

## Extension contract

- Extensions wrap a native case; they are not themselves `UnitEnum` or `BackedEnum`.
- Concrete extensions should accept the specific enum type in a constructor or factory, and declare the generic type with `@extends EnumCase<YourEnum>`.
- A subclass overriding the constructor must call `parent::__construct()` with the wrapped case. Readonly subclasses may add their own initialized readonly state. If the parent constructor is omitted, case access throws `LogicException`. Readonly does not enforce deep immutability of additional objects.
- `unwrap()` returns the original case. `is()` and `isNot()` compare native case identity, even across different extension classes; additional wrapper state is ignored. Wrapper object identity is not guaranteed.
- `qualifiedName()` uses the native enum class and case name. `qualifiedInfo()` adds the exported backing value for backed cases; pure cases show only the qualified name.
- `EnumCase::of($case)` creates a standard wrapper for any native case. `value()` always returns an int or string; `__toString()` may be overridden for presentation without changing logical values or identity.
- Choose domain names for native enums and role-specific names for wrappers, e.g. `OrderStatus` and `OrderStatusPresentation`, or `AirmailWeight` and `AirmailRateStrategy`.

## Composing enum extensions

An EnumCase extension can retain another extension and reuse its behavior through delegation. This does not require any additional library API. Reuse the OrderStatus and OrderStatusPresentation definitions from the [presentation example](../../README.md#1-presentation-and-context-specific-behavior).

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

This combines behaviors around one native case. [Native Enum Composites](../../README.md#native-enum-composites), in contrast, represent multiple native cases as a single structured value.

## Related examples

- [Presentation / OrderStatus](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Presentation/OrderStatus.php)
- [ByteUnit](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Backed/ByteUnit.php)
- [Backed / Currency](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Backed/Currency.php)
- [External / PaymentStatus](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/External/PaymentStatus.php)
- [Inheritance / Permission](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Inheritance/Permission.php)
- [AirmailPostage.php](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Strategies/AirmailPostage.php)
- [AirmailPostageByFactory.php](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Strategies/AirmailPostageByFactory.php)
- [AirmailPostageByType.php](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Strategies/AirmailPostageByType.php)
- [AirmailPostageByEnum.php](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Strategies/AirmailPostageByEnum.php)
- [Strategies / AirmailPostage](https://github.com/gachakra/php-enumex/blob/21843ce4cc3856c09260422236763ce2a54c3fc8/examples/NativeExtension/Strategies/AirmailPostage.php)

See [common contracts](common.md) and [migration from v2](migration-v3.md).
