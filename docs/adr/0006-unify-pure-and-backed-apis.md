# ADR 0006: Unify pure and backed enum APIs

- Status: Accepted (architectural direction)
- Date: 2026-12-02
- Partially supersedes: ADR 0002, 0003, 0004 and 0005

## Context

The earlier v2 design hid four pure/backed implementation classes behind two abstract factories. Subsequent discussion established a stable logical value for every native case: the native backing value for backed enums and the native case name for pure enums. Value access, lookup and selection now have the same contract for both branches.

The remaining native differences (native backing property, from()/tryFrom(), and native JSON encoding) do not justify separate public wrapper hierarchies. PHP's native from()/tryFrom() must remain untouched; the library supplies strict logical-value lookups under distinct names. JSON serialization is outside this decision.

## Decision

Keep the separation between a single case, a read-only collection and opt-in traits, but eliminate the public pure/backed split.

```text
src/
├── EnumCase.php
├── EnumCollection.php
├── EnumTraits/
│   ├── EnumMethods.php
│   └── EnumCollections.php
├── Internal/
└── ClassBased/
```

EnumCase and EnumCollection are extensible concrete readonly classes in the root Notonza\\PhpEnumEx namespace. Remove UnitEnumCase, BackedEnumCase, UnitEnumCollection, BackedEnumCollection and BackedEnumCollections from the v2 public API.

Keep EnumCase::of($case) and EnumCollection::of($enumClass) as standard factories. They construct the standard base class rather than attempting to instantiate an arbitrary subclass. Constructors are protected; custom subclasses can define their own public constructors or named factories. A custom collection must pass an explicit typed closure to the protected parent constructor. The standard of() factory always supplies the default EnumCase wrapper closure. The final instance method wrapCasesAs($factory) creates a new standard collection with the same native enum class and a replacement wrapper factory, without mutating the original or invoking the factory. Factories receive native cases rather than previous wrappers. This two-stage API fixes the enum generic type before inferring the wrapper type, avoiding PHPStan's widening of the enum type from competing arguments. No custom analyzer extension or second-argument factory is required. There is no implicit subclass fallback or separate extend() hook: this prevents a custom collection from accidentally returning the base wrapper instead of its declared element type. Every produced wrapper must wrap the exact input native case.

All case wrappers use a final value(): int|string; __toString() remains overridable. EnumMethods exposes the same logical value. EnumCollections provides value operations for all native enums. The original native enum properties and functions remain unchanged.

Both collection APIs provide fromName()/tryFromName(), fromValue()/tryFromValue(), has()/hasValue(), values() and valueToElement(). The trait retains of() as an alias for fromName(); the instance collection reserves of() for construction. Missing lookups return null in try variants and throw ValueError in throwing variants. Non-int/string value inputs throw TypeError in both value lookup variants; hasValue() returns false. Name lookups also reject non-string inputs with TypeError, and has() returns false for them. Match strictly, without PHP weak-mode coercion. Trait lookup entry points call the internal lookup directly rather than delegating to overridable application methods. The same rule applies to collection enumeration and selection, and isNot() compares native case identity directly: application-defined is(), elements() or iterate() methods do not change other library-provided operations. An application can still replace individual trait methods explicitly. Both APIs reject duplicate value-map keys with LogicException before returning a map. Do not catch factory failures in try lookups.

Both collection APIs accept native cases, wrappers around the same case, or exact logical values as array selectors. Pure case names now match; backed case names match only if equal to the backing value. Closure predicates receive native cases in the trait and wrapped cases in EnumCollection. Keep declaration order and name keys; array matching need only generate matching wrappers, and closure matching generates once per evaluated case. Metadata and unsuccessful lookups do not generate wrappers.

Reuse stable internal algorithms for logical values, strict lookup, array matching and debug formatting. Do not force reuse of traits themselves inside composition wrappers or change Class-based Enum semantics. The collection implements Countable and IteratorAggregate; no default wrapper cache.

## Alternatives considered

- Naming the wrapper-selection method `casesAs()` or `wrapCaseAs()`: prefer `wrapCasesAs()` because the operation selects the wrapping policy for all cases in a collection, even though the factory receives one native case at a time. A shorter `casesAs()` alias may be considered later if usage warrants it; it is not part of the current v2 API or a commitment to add it. Any future alias must preserve the same generic type inference, immutability, lazy generation and native-case identity contract.
- Separate pure/backed public classes and dispatch with a factory: previously accepted, now unnecessary once their contracts coincide. A custom subclass can still enforce a domain-specific native enum type through its constructor.
- Keep BackedEnumCollections separate: redundant under the shared logical-value contract.
- Define from()/tryFrom() in the common trait: conflicts with PHP's native backed enum methods.
- Allow custom logical values: rejected in ADR 0004; presentation remains separate from identification.

## Consequences

The new API no longer requires the caller to know whether the underlying enum is backed. Case identity and value semantics remain stable across strategies and presentation contexts. Custom collections and closure factories retain the original extension use cases.

This supersedes the six-class layout and factory dispatch in ADR 0002/0003, the trait-specific pure-name matching exception in ADR 0004, and the trait-semantics preservation clause in ADR 0005. Other decisions (composition, read-only views, no cache, strict identity, migration isolation and review) remain in effect.

The namespace placement, constructor visibility, nullable lookup exceptions and trait alias are implementation decisions made for the agreed architecture; review them alongside the code. PHPDoc binds the factory result to the originating enum and its concrete wrapper type. A factory variable should carry a typed Closure signature; an untyped Closure alone cannot establish its element type. PHPDoc inference still requires independent static-analysis verification. The former six-class implementation remains in Git history (commit 06ed10bbea46a70d0b43ab1b6822cb2e56e13dfe).
