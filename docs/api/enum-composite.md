# EnumComposite

[Documentation index](../README.md) · [Main README](../../README.md)

`EnumComposite` represents several native enum cases as one readonly value. Unlike an EnumCase wrapper's additional context, all retained cases participate in structural comparison. Cases may belong to different enum types or repeat the same type. A composite is not a collection of every case of one enum type.

## Representing sequences of enum cases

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

## Order and duplicate policies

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

## Structural equality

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

## Membership and access

Use `has()`, `hasAll()`, and `hasAny()` to check membership. Repeated targets in hasAll() require repeated occurrences. Empty and singleton composites are supported. `isEmpty()` and `isNotEmpty()` check whether the composite itself contains any cases. `hasAll()` with no targets is true and `hasAny()` with no targets is false, regardless of whether the composite is empty. `at()` throws OutOfBoundsException for a missing zero-based index. Named variadic keys are not retained.

Native PHP serialization and deserialization are not supported yet. The final `__serialize()` and `__unserialize()` hooks throw `LogicException` for serialization and ordinary object-format restoration of EnumComposite and its subclasses. Subclasses implementing the legacy `Serializable` interface are outside the supported serialization contract: PHP can dispatch legacy `C` records directly to their `unserialize()` method, bypassing the inherited hook. Do not use this interface to persist composites. Persist the required domain data explicitly and reconstruct the composite through its normal construction API instead.

## Domain-specific composites

A subclass can name the roles of its components and add behavior. Continuing the [decision table example](../../README.md#6-decisions-based-on-combinations-of-enum-cases), reuse OrderStatus from the presentation example and define UserRole:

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
