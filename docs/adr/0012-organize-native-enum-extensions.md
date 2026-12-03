# ADR 0012: Organize native enum extensions by concept

- Status: Accepted (for the next major development cycle; release version remains a separate decision)
- Date: 2026-12-03
- Related: ADR 0001, 0002, 0006, 0008, 0010, 0011

## Context

Native enum extension classes currently share the root package namespace. EnumCase, EnumCollection and EnumComposite are distinct concepts, but all extend native enum behavior through composition. Class-based Enum is a separate abstraction with its own historical contract; native enum traits add methods directly to enums. Composite already includes policy types and a builder. Collection may later gain a lazy view (ADR 0008). Organizing the API solely by current file count risks repeated namespace changes as these concepts evolve.

## Decision

Use `Notonza\PhpEnumEx\Extension` for external extensions of native enums, with concept-specific namespaces:

| Namespace relative to package root | Types |
| --- | --- |
| Extension\Case | EnumCase |
| Extension\Collection | EnumCollection |
| Extension\Composite | EnumComposite, EnumCompositeBuilder, CompositeOrder, CompositeDuplicates |

Mirror these namespaces under src/ using the existing PSR-4 mapping. Retain EnumTraits, ClassBased (including Exceptions), and Internal at their existing locations. Internal is for shared implementation details, not a public extension API. Keep class names and method contracts unchanged. Class-based nameToElement() remains supported.

A namespace may contain only one class: conceptual independence, not file count, determines its boundary. Add new concept namespaces when concrete needs justify them; do not pre-create empty directories or introduce speculative abstractions. A lazy collection view, specialized composite contracts, flags or enum-keyed maps are possible directions, not accepted features or API commitments.

## Alternatives

- Keep root-level types: concise imports, but weak grouping as extension concepts acquire related types.
- Move only composite support types: preserves short imports for principal types but separates the composite from its own policies and builder.
- Use Case, Collection and Composite directly under the package root: expresses concept boundaries but not their shared role as native enum extensions distinct from ClassBased and EnumTraits.
- Place Composite beside Extension: rejected because composite is itself a native enum extension.

## Consequences

Imports, fully qualified references, documentation, test fixtures and static-analysis paths must follow the new namespaces. This is a breaking namespace change intended for the next major release. Do not add compatibility aliases without a separate decision; v2 remains available at its release tag. Persisted class names and serialized objects referencing the old names may require application-level migration. Historical ADRs retain their original context and names; this record supersedes their previous namespace placement where applicable. The new structure does not change runtime semantics or establish any new collection or composite feature.
