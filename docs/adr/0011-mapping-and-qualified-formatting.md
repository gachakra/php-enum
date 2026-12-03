# ADR 0011: Explicit mapping and qualified formatting APIs

- Status: Accepted (reviewed API for v3)
- Date: 2026-12-03
- Related: ADR 0004, 0006, 0007, 0009, 0010

## Context

The native APIs used elements() for a name-keyed map and valueToElement() for a value-keyed map. This obscured the difference between native cases and configured wrapper elements. Canonical names and debug output were useful technical representations but their names did not clearly express qualification or distinguish returning strings from printing.

The owner chose to revise the native API in the next major development cycle and preserve historical Class-based Enum operations through aliases rather than rewriting their implementation. The release version remains a separate decision.

## Mapping decision

Use the source-to-target pattern for complete maps, not individual lookups:

- nameToValue() and valueToName(): original logical values and exact case names.
- nameToCase() and valueToCase(): original native instances.
- nameToElement() and valueToElement(): configured EnumCase wrappers in the instance collection.

The native collection exposes all six. The native trait exposes the four case and scalar maps because it has no wrapper factory. Rename native elements() to nameToElement() in the instance collection and to nameToCase() in the trait; rename the trait's valueToElement() to valueToCase(). Do not add native aliases for the replaced names. Keep the instance valueToElement() contract. Native cases(), protected raw-case access, single lookup, selection and iteration retain their existing meanings.

Scalar and native-case maps do not invoke the wrapper factory. The maps preserve declaration order. Logical values remain their original int/string types; PHP array-key conversions apply only to value keys. Reuse the existing checked value map for all value-keyed operations; detect key collisions before invoking any wrapper factory. Empty maps are valid. Do not use application-overridable trait methods as implementation dependencies.

## Qualified formatting decision

Use qualifiedName() and qualifiedInfo() for single cases; qualifiedNames() and listQualifiedInfo() for collections. Retire native canonicalName(), debugOutput() and listDebugOutput(). Qualification describes the technical identity of the case, not a business name or stable persistence identifier. The receiver already identifies a case, so a Case prefix would be redundant. Info is not pluralized; list makes the collection return shape explicit.

Example: App\\Currency::JPY and App\\Currency::JPY => 392. Preserve the existing format without a leading namespace separator, the delimiter parameter, exported backing values and the pure-case name-only rule. Return strings, never print. Do not include wrapper-specific extra state. Qualified list operations do not invoke wrapper factories.

Considered alternatives include fullName(), caseInfo(), enumInfo(), debugString(), debugStrings(), qualifiedCaseName(), and qualifiedNameAndValue(). FullName may suggest a business display name; debug-only names unnecessarily restrict usage; Case repeats the receiver's concept; long names expose formatting details. QualifiedInfo is a library-specific term paired with qualifiedName. FQCN denotes a class name, not a case-qualified name.

## Historical class-based API

Keep constants(), elements(), valueToElement(), canonicalName(), debugOutput() and listDebugOutput() and their internal calls intact. Add nameToValue() as an alias of constants(); nameToElement() and nameToCase() as aliases of elements(); valueToCase() as an alias of valueToElement(). The case aliases return the existing class-based elements, not native cases. ValueToName() projects the checked value-to-element map to names. QualifiedName(), qualifiedInfo() and listQualifiedInfo() delegate to their existing counterparts; qualifiedNames() projects canonical names. These projections reuse existing implementations instead of introducing independent formatting, caching or key-conversion algorithms.

Do not change the historical logical value domain (bool, float, int, string, null), validation, caches, exceptions or internal usage. Keep old names available without deprecation.

## Compatibility and verification

Native renames are breaking API changes. New final methods may collide with downstream subclass methods, including class-based subclasses even though historical names remain. Do not treat this as a backward-compatible v2 release. Update public migration instructions, PHPDoc, executable examples and type/runtime fixtures. Review all changed signatures, array-key behavior, empty cases, lazy wrapper generation, and class-based aliases on PHP 8.4 and 8.5 before release.

### Independent review follow-up

The maintainer approved retaining the new aliases after the review of PR #18. PHP resolves declared method names case-insensitively before __callStatic(), so the new names can shadow previously valid constant shortcuts. Static aliases return their normal map or list; a non-static alias called statically raises an error. Explicit of() lookups still return the original cached element. The migration guide lists all newly reserved names, and regression tests cover both dispatch outcomes and explicit lookup. This is an accepted breaking change for the next major release, distinct from subclass declaration conflicts.

Keep the native valueToName() projection intact. The PHPStan 2.3.7 diagnostic for the empty trait consumer is a false positive because the map callback is never executed. Use the existing report checker with an exact consumer, method range, identifier and message match; keep the empty fixture and fail unrelated diagnostics. Revisit the allowance on analyser upgrades. Omit the unresolved Pure attribute from the new qualifiedInfo() forwarding alias while leaving the original debugOutput() annotation and implementation intact.

Mapping is separate from scalar lookups, EnumComposite, and future immutable/lazy collection designs.

## v3 release preparation (2026-12-03)

The reviewed mapping and qualified-formatting API from PR #18, including the historical Class-based aliases, is accepted for v3. Native renames, downstream declaration conflicts and newly reserved Class-based shortcut names are accounted for by the major release. The migration notes describe the public changes; the existing PHPStan allowance remains narrowly scoped. Earlier references to an undecided next major version record the historical discussion.
