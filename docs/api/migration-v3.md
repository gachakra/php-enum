# Migration from v2 to v3

[Documentation index](../README.md) · [Main README](../../README.md)

The native extension namespaces and several mapping and qualified-formatting APIs change in v3. The [v2.0.0 README](https://github.com/gachakra/php-enumex/blob/v2.0.0/README.md) remains available for v2 users.

## Namespaces

Move imports of `Notonza\PhpEnumEx\EnumCase` to `Notonza\PhpEnumEx\Extension\Case\EnumCase` and `Notonza\PhpEnumEx\EnumCollection` to `Notonza\PhpEnumEx\Extension\Collection\EnumCollection`. The composite types are new in v3. Update fully qualified type references, PHPDoc, and configuration containing class names as well. The class names, PSR-4 root, EnumTraits and ClassBased namespaces remain unchanged. No legacy namespace aliases are provided. If an application persists PHP objects or class names containing the old namespaces, handle that migration explicitly.

## Mapping, qualified information and method conflicts

For native EnumCase and EnumMethods, replace `canonicalName()` with `qualifiedName()` and `debugOutput()` with `qualifiedInfo()`. Replace `listDebugOutput()` with `listQualifiedInfo()` on EnumCollection and EnumCollections. Replace EnumCollection's `elements()` with `nameToElement()`, and the EnumCollections trait's `elements()` / `valueToElement()` with `nameToCase()` / `valueToCase()`. EnumCollection's `valueToElement()` is unchanged. Check application-defined methods for collisions with new or renamed methods provided by the native traits and with final methods inherited from extension classes. The historical [Class-based Enum API](../../README-ClassBased.md#mapping-and-qualified-information-aliases) retains its original names, but new methods may conflict with subclass methods or case-insensitive constant shortcuts.

Compatibility note for upgrades from v2.0.0: the new final collection methods can conflict with methods already declared by custom subclasses. Rename conflicting methods before upgrading. This includes new `isEmpty()` and `isNotEmpty()` methods.

See the [public namespace table](README.md).
