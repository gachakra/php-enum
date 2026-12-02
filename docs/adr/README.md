# Architecture decision records

These records capture the motivation and decisions behind PHP EnumEx, including the proposed v2 architecture. They describe design intent, not a claim that the implementation or release already exists.

| ADR | Decision | Status |
| --- | --- | --- |
| [0001](0001-compose-native-enum-behavior.md) | Compose behavior around native enums | Accepted |
| [0002](0002-separate-case-and-collection.md) | Separate case and collection abstractions | Accepted |
| [0003](0003-factories-and-instance-collections.md) | Hide standard implementations behind factories; use instance collections | Accepted |
| [0004](0004-stable-identity-and-values.md) | Keep case identity and values stable; allow presentation to vary | Accepted |
| [0005](0005-v2-migration-and-validation.md) | Isolate the v2 redesign and validate it before release | Accepted |

Accepted means the architectural direction was agreed on 2026-12-02. Open implementation details are identified separately and must not be treated as finalized API contracts. Amend or supersede these records when decisions change.
