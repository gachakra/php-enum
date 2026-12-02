# ADR 0003: Hide standard implementations behind factories; use instance collections

- Status: Accepted (architectural direction)
- Date: 2026-12-02
- Partially superseded by [ADR 0006](0006-unify-pure-and-backed-apis.md); read the newer decision for the final shared API.

## Context

Callers should not have to inspect a native enum to decide whether to instantiate the pure or backed wrapper. Native cases are unique instances managed by PHP; an additional wrapper cache is unnecessary for the default contract.

## Decision

Expose these standard entry points:

```php
$case = EnumCase::of(OrderStatus::Paid);
$statuses = EnumCollection::of(OrderStatus::class);
```

The abstract base factories choose UnitEnumCase / UnitEnumCollection or BackedEnumCase / BackedEnumCollection according to the supplied native enum. Test for BackedEnum before the pure branch because BackedEnum extends UnitEnum. Validate class strings as actual enum types, including enums with no cases.

The default collection always produces case wrappers, never raw native enum cases. unwrap() exposes the original case when required. fromName() is the instance lookup name because of() is reserved for the static collection factory.

Allow a Closure to select or construct a custom case wrapper and capture additional context:

```php
$statuses = EnumCollection::of(
    OrderStatus::class,
    fn (OrderStatus $case)
        => new OrderStatusPresentation($case, $locale),
);

$statuses->fromName('Paid')->label();
```

A collection must consistently apply the chosen construction policy. A factory must produce a compatible EnumCase wrapping the exact input case, with the corresponding pure/backed value semantics. Do not silently accept a different case or raw native case. These requirements are runtime invariants as well as documentation goals.

Collection methods are instance methods: elements(), names(), count(), has(), fromName(), filter(), except(), iterate(), iterateFilter(), iterateExcept(), and the common value operations described in ADR 0004. Preserve name keys and native declaration order. Eager results are arrays; iterator variants are generators with lazy wrapper construction and predicate evaluation.

Do not cache generated wrappers by default. Repeated retrieval need not return the same wrapper object; comparison through is() concerns the native case instead. Capture additional state in the factory or in a custom collection, not a shared global registry. Readonly does not guarantee deep immutability of objects captured by a closure.

## Alternatives considered

- Require a collection subclass for every enum/context: too much boilerplate for direct use.
- Accept only a case-wrapper class name: imposes constructor conventions and makes additional state awkward.
- Add static collection methods to case wrappers: no natural place for per-collection context.
- Return raw cases by default and wrappers only with a factory: inconsistent public element API.
- Cache every wrapper: unnecessary second identity layer, with additional state and lifetime complexity.

## Open implementation details

- Exact factory signatures, visibility and safe construction of subclasses with additional constructor arguments. The standard factory dispatch must not pretend to instantiate an arbitrary subclass with an unknown constructor.
- How custom collections provide their construction policy (constructor-supplied closure, protected hook, or both).
- Precise PHPDoc templates and conditional return types, including custom wrapper inference; verify in static analysis rather than assuming the documentation works.
- Whether to provide Countable and IteratorAggregate (proposed); additional API parity such as random() and listDebugOutput().
- Exception types and validation timing for invalid enum classes, malformed factories, empty enums and missing parent construction.
- Array predicates should follow the identity and strict logical value rules in ADR 0004. Confirm whether and when a wrapper is generated for array-based matching; do not weaken iterator laziness.
