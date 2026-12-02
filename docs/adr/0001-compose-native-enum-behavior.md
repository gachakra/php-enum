# ADR 0001: Compose behavior around native enums

- Status: Accepted (architectural direction)
- Date: 2026-12-02

## Context

The library began as a class-based enum implementation in 2019, before PHP provided native enums. Native enums now support methods, interfaces and stateless traits. The library should complement native enums, not replace them where native features already suffice.

The v1 native extension classes wrap a native case in a readonly object. They allow independent behavior, additional instance state and class inheritance without altering the enum definition. The v2 design retains this composition principle.

During the README redesign, a ByteUnit formatter was considered as the introductory example. A fixed numeric formatting method can be implemented directly on a native enum. Even decimal and binary size formatting can be represented by another native enum (ByteSizeFormat) when the set of formats is finite. Turning each format into a separate strategy merely to use the library adds unnecessary abstraction.

## Decision

- Keep intrinsic domain behavior on native enums where appropriate.
- Use opt-in traits for reusable operations on enums whose definitions the application controls. Rename the NativeTraits namespace to EnumTraits in v2.
- Use composition when behavior must be added externally, when a class must carry additional state, or when class inheritance is useful.
- Retain the existing class-based enum approach for use cases including inherited constant sets and backing types not supported by native enums.
- Demonstrate library-specific benefits without implying that ordinary PHP classes, helper functions or native enums cannot implement the same domain logic.

Strategy and presentation remain important use cases. Strategy separates the choice of implementation from business processing; the ability to introduce new strategies is not a prerequisite. If a workflow explicitly needs both implementations, direct construction is appropriate. A factory or dependency injection can hide the choice when configuration selects an implementation for a particular lifecycle.

For presentation, a case wrapper can retain a locale or other context while preserving the original case. A collection can apply that context consistently across all cases.

## Consequences

The library's value is a consistent set of enum-aware operations and reusable composition, rather than a claim that wrapping is always necessary. AirmailWeight is a useful strategy example; localized OrderStatus demonstrates presentation and context. ByteUnit is useful for showing exact numeric values and formatting, particularly together with collection operations. FilePermission demonstrates bit flags and collection predicates through traits.

The motto remains: Same enum, different behavior.

## Historical references

PR [#13](https://github.com/gachakra/php-enumex/pull/13) initially introduced numeric formatting and bit-flag examples before the v2 case/collection redesign. The following commit-pinned snapshots preserve the earlier examples and README structure, including the ByteUnit formatter introduction that was reconsidered. The sample itself is not rejected; its suitability as the primary motivation for native extension was reconsidered.

- [Native README before the redesign](https://github.com/gachakra/php-enumex/blob/7c10c49af5803866f972faa6cc3e1452bb38cfc8/README.md)
- [Class-based README](https://github.com/gachakra/php-enumex/blob/7c10c49af5803866f972faa6cc3e1452bb38cfc8/README-ClassBased.md)
- [Executable examples at the same commit](https://github.com/gachakra/php-enumex/tree/7c10c49af5803866f972faa6cc3e1452bb38cfc8/examples)
- [Original numeric and bit-flag example commit](https://github.com/gachakra/php-enumex/commit/ca02ffdf2104698b021c78662ac65837993e423d)

Keep these commits reachable when integrating the documentation PR; do not rewrite or discard the historical example commits.
