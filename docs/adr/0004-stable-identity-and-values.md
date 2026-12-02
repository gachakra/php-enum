# ADR 0004: Keep case identity and values stable; allow presentation to vary

- Status: Accepted (architectural direction)
- Date: 2026-12-02
- Partially superseded by [ADR 0006](0006-unify-pure-and-backed-apis.md); read the newer decision for the final shared API.

## Context

A pure native enum has a unique case name but no backing value. A backed enum has a name and an int or string backing value. A common wrapper API can hide this difference while keeping identification independent of presentation and context.

## Decision

Both wrapper branches expose name(), value(), unwrap(), is(), isNot(), canonicalName(), debugOutput() and string conversion.

- UnitEnumCase::value() returns the original native case name as a string.
- BackedEnumCase::value() returns the original backing int or string.
- value() is final in both branches, rather than an overridable custom representation. The base contract returns int|string.
- Keep native identification, unwrap(), comparison and diagnostic operations non-overridable, consistent with the v1 case wrapper.
- __toString() defaults to (string) value() and is overridable. Domain and presentation methods remain freely extensible.

For example:

```php
$status->name();  // 'Paid'
$status->value(); // 'Paid'
(string) $status; // e.g. localized label '支払い済み'
```

The default pure value is a library-defined logical value, not a new PHP native backing value. Native enum behavior remains unchanged.

is() compares native case identity, not the wrapper class, wrapper instance identity, presentation state or a coincidentally equal backing value. Two wrappers in different locales or strategies can represent the same original case. This does not mean that their behavior or business policy is identical.

Expose values(), hasValue(), fromValue() and valueToElement() for both collection branches. Use the stable logical value, not __toString(), to perform value lookup. Strict equality is required, including in weak typing mode. Names and logical values coincide for the pure branch but need not coincide for backed enums.

Conditional collections accept a Closure or an array. The intended array matching contract is native case identity (including wrappers around that same case) or a strictly equal logical int/string value. Pure case names therefore become valid logical-value selectors for the new collection API. This is distinct from the existing NativeTraits behavior for pure enums, which does not match raw strings as backing values.

## Alternatives considered

Allowing arbitrary overrides of value() on pure wrappers was rejected: it can introduce collisions, context-dependent identification, ambiguous fromValue() and inconsistent collection matching. Provide separate domain or presentation methods and overridable string conversion instead.

## Consequences

Both branches have a common value and lookup contract; clients can use the base types without checking the concrete implementation for ordinary value access. PHP array-key conversion still applies to valueToElement(); implement and test preservation of distinct supported values and avoid silent overwrite. Do not conflate a case's logical value with a display label.
