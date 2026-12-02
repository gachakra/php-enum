# ADR 0002: Separate case and collection abstractions

- Status: Accepted (architectural direction)
- Date: 2026-12-02
- Partially superseded by [ADR 0006](0006-unify-pure-and-backed-apis.md); read the newer decision for the final shared API.

## Context

In v1, EnumExtension and BackedEnumExtension wrap individual native enum cases. They cannot directly reuse native enum collection traits, which depend on static cases() and native enum identity.

An individual case already identifies its enum type, but generating wrappers for every case requires a construction policy. For example, a localized order status needs a locale for each generated wrapper. Adding static collection methods to the case wrapper would obscure this context. An instance-based collection is a more natural owner of the enum class and wrapper construction policy.

## Decision

Separate the public abstractions into two independent hierarchies:

```text
EnumCase (abstract readonly)
├── UnitEnumCase
└── BackedEnumCase

EnumCollection (abstract readonly)
├── UnitEnumCollection
└── BackedEnumCollection
```

The names UnitEnumCase and UnitEnumCollection denote the pure (non-backed) branch in this architecture, even though PHP's UnitEnum interface also covers backed enums.

Case wrappers represent exactly one native enum case and provide instance-level access, comparison and extension of behavior.

Collections represent the complete declared case set of a particular native enum, with an optional case-wrapper factory. They generate case wrappers through composition. The collection is not a subtype of a case wrapper, nor is a case wrapper a subtype of a collection.

Do not introduce a common EnumExtension base solely to share a name or implementation. EnumEx remains the library concept. Share internal algorithms where doing so is useful without weakening public contracts.

Collections are read-only views of declared enum cases, not mutable containers or sets of arbitrary membership. Do not provide add(), remove() or clear(). Filtering returns a result without changing the source collection. EnumSet was rejected as the name because it suggests independently maintained subsets and set algebra.

## Consequences

A caller can use either abstraction independently or compose them. Native enums need no changes for either approach. Case and collection-specific behavior can be independently extended.

The six class names replace the original extension naming in the v2 design. Exact namespace placement and constructor visibility remain implementation details to settle and document; EnumTraits is the agreed replacement namespace for NativeTraits.
