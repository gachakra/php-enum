# ADR 0007: Separate general and explicit array selection

- Status: Accepted
- Date: 2026-12-02

## Decision

Apply these signatures to EnumCollection, EnumCollections and Class-based Enum (instance or static as appropriate):

```php
filter(array|Closure $selector): array
reject(array|Closure $selector): array
only(array $selectors): array
except(array $selectors): array

iterate(): Generator
iterateFilter(array|Closure $selector): Generator
iterateReject(array|Closure $selector): Generator
iterateOnly(array $selectors): Generator
iterateExcept(array $selectors): Generator
```

filter/reject accept either representation of a selection rule without caller-side type dispatch. only/except communicate explicit array selection and exclusion. Preserve declaration/reflection order, name keys, strict logical-value matching and each existing enum equality contract. Closure predicates receive native cases, wrappers or class-based elements as before. Reject complements filter; only and except use the same array matching rules. An empty selector array matches nothing. Preserve lazy generation, single evaluation per visited element, and independence of trait operations from application-defined overrides.

The singular selector names a selection rule; plural selectors names the explicit array entries. PHP named argument labels are part of the API.

## Consequences

This is a v2 breaking change: migrate except(Closure) to reject(Closure) and iterateExcept(Closure) to iterateReject(Closure). Rename named arguments filtering/excluding to selector for general operations or selectors for array-only operations. New method names may conflict with application-defined methods or Class-based Enum magic constant access (use of() for colliding names). Existing filter(array) remains supported.

No change to wrapper caching, identity or native enum APIs. See ADR 0008 for the separate potential lazy view.
