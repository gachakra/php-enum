# ADR 0005: Isolate the v2 redesign and validate it before release

- Status: Accepted (architectural direction)
- Date: 2026-12-02
- Partially superseded by [ADR 0006](0006-unify-pure-and-backed-apis.md); read the newer decision for the final shared API.

## Context

v1.0.0 is released. The collection filtering improvements in PR #11 are on develop, and PR #12 promotes develop to main for the candidate v1.1.0 release. PR #13 adds ByteUnit and FilePermission examples and README improvements. The v2 architecture renames and replaces public case wrapper types, adds collection wrappers and renames the native traits namespace.

## Decision

Keep the v2 work separate from the v1 release path. Use a dedicated v2 development branch based on the current develop. Reuse PR #13 as the v2 README/example work rather than merging those intermediate examples into the v1 release path. Integrate the documentation with the final v2 API before merging it. Do not merge main or tag/publish a release as part of design work.

Treat the new naming and behavior as breaking public API changes; the intended major release is v2.0.0, not a final released version. Preserve existing Class-based behavior unless explicitly approved. Preserve the existing native trait semantics apart from the namespace migration unless a separate change is agreed.

Implementation and verification should proceed in reviewable steps:

1. Record design decisions before modifying library code.
2. Implement and migrate the case wrapper hierarchy while preserving native case identity and adding stable pure values.
3. Implement the collection hierarchy, factory dispatch, strict lookups, eager and lazy filtering, and factory-result validation.
4. Migrate the native traits namespace and all affected references.
5. Add tests for both enum kinds, empty enums, invalid input, identity across wrappers, strict value matching, factory mismatch, context propagation, order, no wrapper identity guarantee and lazy evaluation.
6. Update README and executable examples for the final API; keep strategy, presentation, external enum and trait usage distinct. AirmailWeight and localized OrderStatus can demonstrate case/collection composition. ByteUnit and FilePermission remain useful numeric and bit-flag examples without forcing unnecessary abstractions.
7. Run the PHP 8.4 and 8.5 CI matrix, PHPUnit, executable examples, lint and distribution archive checks. Ensure v2 branch PRs receive CI coverage. Ask Codex for an independent design and implementation review before merging.

The maintainer and the current Enum Architect own design decisions. The independent reviewer should challenge implementation and assumptions rather than treat this ADR as proof of correctness.

## Open implementation details

The exact compatibility/migration guide, final namespace layout, version release sequence, and final public signatures must be checked with the maintainer as appropriate. The implementation is not yet validated. The release date is not decided.

Keep ADRs in the repository as development documentation; they need not be included in Composer dist archives. This avoids changing the existing package archive contract solely for architecture records.
