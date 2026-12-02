# ADR 0010: Explore a composite of native enum cases

- Status: Proposed (exploration; not implemented)
- Date: 2026-12-03
- Related: ADR 0001, 0004, 0006, 0007, 0008, 0009

## Context

EnumCase extends one native case while preserving that case's identity. EnumCollection represents the entire declared case set of one native enum and a wrapper factory. Additional state in an EnumCase subclass can include another enum or wrapper, but is() intentionally ignores that state. A predicate involving multiple enums can often be written as a native enum method or a helper; it does not by itself justify a new library abstraction.

The possible new value is to represent several native cases as one structured value, give the whole structure domain-specific behavior, and compare or select the structure according to an explicit contract. Examples include an order status and user role, departure and arrival countries, or selected permissions. The same enum type may occur multiple times (for example, origin and destination); restricting all components to different enum types would rule out valid domains.

## Naming and scope

Consider an independent extensible readonly class, provisionally EnumComposite or EnumCompound. Do not make it a subtype of EnumCase: its logical value and identity would differ. The owner currently favors Composite/Compound; the final name is open.

Other candidates discussed: EnumCombination (explicit combination), EnumTuple (ordered positional value), EnumSet (unordered unique set), EnumGroup, EnumBundle and EnumCases. Reserve EnumCases as a possible name for a future collection of arbitrary cases or wrappers, rather than consuming it for a structured combination. EnumTuple and EnumSet would imply only one of the possible structural contracts. EnumComposite is not a promise of the GoF Composite pattern. EnumTable is a separate candidate for a mapping from combinations to results, not a name for one combination.

Keep EnumCase, EnumCollection and their existing identity and lookup contracts unchanged. Do not add implicit flattening, mixing of unrelated wrappers, or multi-case identity to EnumCase.

## Structural policies

Two independent dimensions describe the intended comparison contract:

| Candidate type | Order matters | Duplicate cases allowed |
| --- | --- | --- |
| List (or Tuple) | Yes | Yes |
| OrderedSet | Yes | No |
| Multiset | No | Yes |
| Set | No | No |

The owner prefers Multiset over Bag. List is a plausible replacement for Tuple because the proposed general abstraction accepts an arbitrary number of components. Tuple often conveys fixed arity or positional roles, while List describes a sequence. OrderedSet is somewhat longer but makes the uniqueness requirement visible. In other APIs an ordered set can preserve iteration order while ignoring order in equality; here the intended policy is explicitly order-sensitive comparison, not merely preserving insertion order.

Alternative vocabularies considered: Sequence / UniqueSequence / Group / UniqueGroup; OrderedMultiset / OrderedSet / Multiset / Set; Ordered / OrderedUnique / Unordered / UnorderedUnique. Group and ordered multiset can have other established meanings, and pure policy labels may obscure duplicate behavior. These are alternatives, not additional public cases.

A native enum such as CompositeType (or a corresponding CompoundType) could describe the policy. For example, two bits encode the two dimensions independently:

```php
enum CompositeType: int {
    case List       = 0b11;
    case OrderedSet = 0b10;
    case Multiset   = 0b01;
    case Set        = 0b00;

    public function isOrderSensitive(): bool {
        return ($this->value & 0b10) !== 0;
    }

    public function allowsDuplicates(): bool {
        return ($this->value & 0b01) !== 0;
    }
}
```

The bit layout is illustrative, not a committed numeric contract. A pure enum with explicit match-based predicates is also possible. If binary flags are used, the owner prefers readable binary literals. Separate storage, iteration and equality semantics: ignoring order in a comparison need not discard input order for iteration. Duplicate handling for a uniqueness policy (reject, deduplicate, or another explicit approach) is unresolved. Avoid silently losing information before this is decided.

## Proposed construction API

Select the structure first, then supply its components. The owner prefers a two-stage builder/factory style rather than passing the type as the first argument of of().

```php
$composite = EnumComposite::as(CompositeType::List)
    ->of(
        Country::Japan,
        Country::France,
    );
```

The preposition-like name as() is preferred so far; with(), by(), using() and type() were considered. The intermediate object could be an immutable type-bound factory with of(UnitEnum ...$cases): EnumComposite. A separate public builder class is not yet required by this proposal. PHP permits keywords such as as/list in method names, but verify the proposed exact declarations and call syntax on supported PHP versions.

When the general API is stable, consider direct convenience factories:

```php
EnumComposite::list(Country::Japan, Country::France);
EnumComposite::orderedSet(Country::Japan, Country::France);
EnumComposite::multiset(Country::Japan, Country::France);
EnumComposite::set(Country::Japan, Country::France);
```

If Tuple is chosen instead, the corresponding direct convenience method would be tuple(). These shortcuts take cases directly and return the composite, not a builder requiring a subsequent of() call. Do not commit to adding shortcuts before the core construction API is settled. The dynamic type path should not require caller-side branching.

Subclasses could select their structure and constrain component types in a constructor or named factory, for example:

```php
final readonly class TravelRoute extends EnumComposite {

    public function __construct(Country $origin, Country $destination) {
        parent::__construct(
            CompositeType::List,
            $origin,
            $destination,
        );
    }
}
```

```php
final readonly class OrderStatusPolicy extends EnumComposite {

    public function __construct(OrderStatus $status, UserRole $role) {
        parent::__construct(
            CompositeType::Set,
            $status,
            $role,
        );
    }
}
```

These are sketches with a hypothetical protected parent constructor. The standard factory should construct the standard base object rather than accidentally invoking an arbitrary subclass constructor, as with EnumCase and EnumCollection. A separate builder cannot directly invoke a protected EnumComposite constructor; choose a legitimate construction mechanism (e.g. a closure created in the base class's scope or another deliberate internal factory boundary). Avoid making a constructor public solely to make the builder work. Validate named variadic arguments, visibility and generics before choosing a concrete implementation.

## Identity and comparison

The owner questions reusing is()/isNot() because this is structural comparison, not the single native-case identity of EnumCase. Prefer explicit comparison names. Candidates include equalsExactly() / equalsIgnoringOrder(), equalsOrdered() / equalsUnordered(), matchesExactly() / matchesIgnoringOrder(), hasSameSequence() / hasSameMembers(). The exact names remain open. equalsCompletely() was discussed, but equalsExactly() is more idiomatic for exact equality.

A possible contract, not yet accepted:

- equalsExactly(): compare the ordered sequence of retained cases, including multiplicity.
- equalsIgnoringOrder(): compare case multiplicities without considering order (not merely membership).
- An optional equals(): compare according to the selected structural policy, with different types comparing unequal. Decide whether a general equals() is actually useful or should be omitted in favor of explicit methods.

For example, reversing Japan and France changes an exact ordered comparison but not an order-insensitive one. Two occurrences of Japan must not compare equal to a single occurrence under multiset equality. A set policy may normalize or reject duplicate input, depending on the eventual contract. If normalization discards information, an exact comparison can only compare the retained representation; document this explicitly.

Compare original native enum cases by strict identity, never by raw backing value or case name alone. Different enum types can have identical names and backing values. Use one symmetric contract for comparisons across different subclasses; do not allow one operand's overridable order policy to make a->equals(b) disagree with b->equals(a). If policy-based equality exists, decide how structural type, subclass identity and additional context participate. A pair of explicit final comparison operations may be simpler than an overridable comparison hook.

## Possible operations and implementation considerations

An earlier exploratory EnumCases sketch stored a list, removed duplicates and compared set membership with is(). That sketch served to explore the idea, but should not be copied as the implementation: it discards duplicate multiplicities and assumes unordered equality.

Start from a list of original UnitEnum instances and preserve information unless the chosen structural policy requires otherwise. Candidate operations are unwrap() returning a list, count(), iteration, has(), hasAll(), hasAny(), and explicit structural comparisons. These names are not yet commitments. In particular, clarify whether hasAll(A, A) requires two occurrences or simply membership; if multiplicity matters, offer a deliberately specified operation. Consider a count-of-case query if warranted.

Questions to settle before implementation:

- Whether empty and singleton composites are meaningful; whether to allow arbitrary arity and heterogeneous types in the base class.
- Whether duplicate cases in Set/OrderedSet are rejected or normalized and whether duplicate enum *types* have any special meaning (normally distinct cases of one type should be allowed).
- Preserve insertion order versus canonical ordering; indexed/role-based access; output shapes and whether unwrap() is the right name.
- Compare sequence, multiset and set semantics consistently; define comparisons across policies and subclasses, and exact case identity even when backing values collide.
- Whether input should be only UnitEnum (preferred initial baseline) or also EnumCase wrappers; if wrappers are accepted, decide flattening versus retaining behavior. Do not assume either.
- Whether any values(), names(), canonical key, debug representation, serialization or map API is needed. Multiple components can have the same name/value, so existing EnumCase's scalar value() is not a suitable implicit contract.
- PHPDoc for heterogeneous variadics, typed subclass constructors/factories, readonly initialization, omitted parent constructor and exact lookup/iteration return types. Do not weaken existing EnumCase generics or introduce a custom analyzer plugin merely to express an appealing signature.
- Runtime complexity and a collision-free strict identity key for frequency comparisons if optimizing beyond a simple list. Do not add hashing, sorting, caching, or mutable set algebra prematurely.

## Future combinations and tables (separate scope)

A possible later abstraction could enumerate the Cartesian product of several enum types, wrap combinations using a typed factory, and filter the resulting domain objects. For example, four order statuses and three user roles give twelve possible pairs. A table abstraction could associate a result with a combination:

```php
$table->get(OrderStatus::Paid, UserRole::Admin);
```

EnumTable, EnumCasesCollection, or another name may be considered separately. A single composite is not a table. A table or product collection raises independent questions about dimensions, positional roles, laziness, combinatorial growth, keys, missing entries, type inference and duplicate axes. Do not implement it as part of the initial composite just because the concept is related. The lazy-view proposal in ADR 0008 remains deferred.

## Validation and next decisions

Before requesting an implementation, settle naming, the four structural policies, duplicate normalization/rejection, construction boundaries and the equality/membership contracts. Prefer a small executable prototype or domain examples to demonstrate benefit beyond native methods, ordinary value objects and the existing wrapper/collection abstractions.

Test order-sensitive reversal; repeated cases; differing multiplicities; distinct enum types with equal names/values; empty/singleton inputs if allowed; duplicate policy; readonly construction; symmetric comparisons across policies/subclasses; pure/int-backed/string-backed cases; and generic inference. Add supported PHP 8.4/8.5 tests, runnable examples and migration/documentation review if the feature is accepted. Do not publish a version or commit to a compatibility policy before scope is agreed.

This record captures an exploration after v2.0.0, not an accepted public API or a release plan. No runtime changes are authorized by this ADR.
