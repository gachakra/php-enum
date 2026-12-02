# EnumEx Coding Style

EnumEx uses a consistent PHP style that makes declarations and conceptual groups easy to scan. These conventions complement the architecture and type contracts; formatting must not change behavior. Apply them to source code, tests, executable examples, and current documentation snippets. Preserve historical documentation and intentionally recorded historical examples.

## Basic Layout

- Use four spaces for indentation, not tabs.
- Place opening braces on the same line as class, enum, trait, method, and control-structure declarations, following existing code.
- Preserve the established blank line immediately inside a class when appropriate. Do not add an unnecessary blank line immediately after an enum's opening brace.
- Use trailing commas in multiline parameter and argument lists where supported and appropriate.

```php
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
}
```

## Declaration Alignment

Align consecutive related declarations within the same conceptual group. Do not align unrelated groups across meaningful blank lines.

Align the assignment operators of backed enum cases and constants, and the variable names of consecutive property declarations where appropriate.

```php
enum FilePermission: int {
    case READ    = 0b000001;
    case WRITE   = 0b000010;
    case EXECUTE = 0b000100;
}
```

Prefer binary literals for bit flags when they make bit positions easier to understand. Bit shifts remain appropriate when they express the intent more directly, such as powers of two for byte units.

```php
private int    $count;
private string $name;
```

Pure enum cases do not need artificial padding.

```php
enum CompositeOrder {
    case Sensitive;
    case Insensitive;
}
```

## Multiline Parameter Alignment

Align the starting position of the variable name (the dollar sign) in consecutive multiline parameter declarations, including promoted properties and variadic parameters.

```php
protected function __construct(
    private CompositeOrder $order,
    CompositeDuplicates    $duplicates,
    UnitEnum            ...$cases,
) {
    // ...
}
```

```php
final public static function as(
    CompositeOrder      $order = CompositeOrder::Sensitive,
    CompositeDuplicates $duplicates = CompositeDuplicates::Preserve,
): EnumCompositeBuilder {
    // ...
}
```

Keep the variadic or reference marker attached to its variable. Do not add padding to ordinary argument expressions merely to align them. Alignment of default-value assignment operators in parameter declarations is not required.

## Match Arm Alignment

Align the `=>` operators within each related group of match arms, including `default`. Align nested match expressions independently.

```php
return match ([$this->status, $this->role]) {
    [OrderStatus::Pending, UserRole::Admin] => true,
    [OrderStatus::Pending, UserRole::Guest] => true,
    [OrderStatus::Paid, UserRole::Admin]    => true,
    default                                 => false,
};
```

```php
$decimals = match ($this->unwrap()) {
    Currency::JPY                => 0,
    Currency::USD, Currency::EUR => 2,
};
```

## Semantic Whitespace

Use blank lines to separate operations and conceptual groups, not as an indiscriminate rule applied between all statements.

```php
$presentation = new OrderStatusPresentation(
    OrderStatus::Paid,
    'ja',
);

$badge = new OrderStatusBadge($presentation);

$badge->label();
$badge->color();
```

Preserve intentional spacing in existing code. Avoid unrelated formatting churn when changing behavior.

## Types and PHPDoc

Use precise native types, readonly where appropriate, and PHPDoc generics that express the actual type contract. Document important behavior, exceptions, and return shapes. For public operations, provide concrete examples in PHPDoc where practical, following the existing EnumCase and EnumCollection documentation style.

```php
/**
 * Returns the retained native cases as a zero-based list in input order.
 *
 * Example:
 * $route->unwrap(); // [Country::Japan, Country::France, Country::Japan]
 *
 * @return list<UnitEnum>
 */
```

Keep example results consistent with the implementation and executable examples. Do not add misleading or redundant annotations solely for formatting consistency.

## Formatting Tools

These conventions are project-specific; they do not claim full PSR-12 compliance. Do not introduce or run blanket automated formatting that removes intentional alignment or semantic whitespace. If automated rules are introduced later, configure them to preserve these conventions and review their resulting diff.
