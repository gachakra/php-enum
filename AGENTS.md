# Agent Guidelines

## Design Philosophy

**Same enum, different behavior.**

- Extend native enums through composition rather than replacing them.
- Preserve native enum identity and logical values. Keep identity, structural equality, presentation, behavior, and context distinct.
- Prefer native PHP features when sufficient; introduce abstractions only when they provide meaningful benefits.
- Respect class-based enums as an independent abstraction.

## Architecture

- Separate responsibilities and use composition, inheritance, and strategy according to the needs of each abstraction.
- Avoid unnecessary dependencies between abstractions. Use explicit construction contracts for extensible classes.
- Consult the [architecture decision records](docs/adr/README.md) before changing established design decisions.
- Distinguish accepted decisions from proposed or superseded designs. A proposed ADR is not an implementation request or an implemented specification.

## Coding Style

Follow [EnumEx Coding Style](docs/coding-style.md). Preserve intentional alignment and semantic whitespace; avoid blanket formatting changes. Use modern PHP features appropriate to the supported PHP versions.

## Type Safety and Static Analysis

- Prefer precise native types and PHPDoc generics where they express the actual contract.
- Preserve strict comparison and avoid unintended scalar coercion.
- Do not unnecessarily change natural PHP code or public APIs solely to accommodate analyzer limitations.
- Prefer narrowly scoped, justified annotations when analyzer-specific workarounds are necessary. Do not suppress unrelated diagnostics.

See [Static Analysis](docs/static-analysis/README.md).

## Documentation

- Keep implementation, PHPDoc, README files, executable examples, and tests consistent.
- Keep the main README focused on the library's concepts, getting started, and representative usage examples. Place detailed API contracts, exhaustive method lists, and development environment details in the [topic-specific documentation](docs/README.md), and link to them from the README instead of duplicating them. Preserve useful examples and links to runnable examples.
- Unless the repository owner has explicitly instructed or approved a README change, consult the owner before editing a README, including edits prompted by implementation changes or review findings. Explain the proposed change and whether it belongs in the README or detailed documentation. Keep related documentation consistent without expanding the approved README scope.
- When reporting completed README changes to the owner, include a direct link to each updated README at the relevant branch or commit, not only a link to the pull request.
- Include concrete usage examples in public API documentation where practical.
- Preserve the historical documentation of class-based enums.
- Record significant architectural decisions in ADRs, including context, alternatives, rationale, and status.

## Testing and Validation

- Follow the validation steps in [.github/workflows/ci.yml](.github/workflows/ci.yml).
- Run PHPUnit, executable examples with assertions enabled, relevant static-analysis checks, and distribution archive checks as applicable.
- Verify compatibility with all supported PHP versions (currently PHP 8.4 and 8.5).
- Never report checks as successful unless actually executed or verified. Distinguish failures, known pre-existing diagnostics, and checks not performed.

## Public API Compatibility

Treat released public APIs as compatibility commitments. Do not introduce breaking changes without explicit justification and maintainer approval. Avoid silently changing the meaning of existing operations or discarding caller-supplied information.

## Security and Privacy

Never expose confidential, sensitive, personal, or environment-specific information in the public repository or associated development activities.

Do not publish:

- Credentials, passwords, API tokens, access keys, private keys, or sensitive environment variable values.
- Personal information not explicitly intended for publication.
- Actual absolute local filesystem paths, home directory paths, local usernames, or machine-specific identifiers.
- Private hostnames, internal network addresses, or environment-specific configuration.
- Private repository contents, unpublished design documents, or internal handover notes.
- Unredacted logs, stack traces, screenshots, or diagnostic output containing sensitive information.

Use repository-relative paths, fictional examples, and neutral placeholders such as `<project-root>` and `<username>` instead of actual environment-specific information.

These restrictions apply to code, comments, documentation, tests, fixtures, commit messages, pull requests, issues, reviews, CI output, and published artifacts. Inspect the intended diff and public output before committing, pushing, or posting. Do not include secrets or private information in a report about a potential disclosure; notify the maintainer through an appropriate non-public channel without reproducing sensitive values.

Do not rewrite published history or take destructive remediation actions without explicit authorization.

## Development Workflow

- Distinguish design consultation, agreed design decisions, and implementation requests.
- Inspect the current implementation, relevant ADRs, and branch state before making changes.
- Keep changes focused on the requested scope. Do not implement unrelated proposals.
- Evaluate review findings against the intended design rather than applying them mechanically.
- Commit, push, open or merge pull requests, publish releases, or modify repository settings only within the maintainer's authorization. Do not rewrite published tags or history without explicit authorization.

### Independent Reviews

When assigned to independently review a pull request:

- Review the actual diff and surrounding implementation at the current PR head. Assess correctness, design contracts, compatibility, type safety, tests, documentation, and security as relevant.
- Verify independently rather than assuming the author's claims or existing CI results establish correctness. Record the reviewed commit and checks performed, including limitations.
- Report actionable findings with severity, repository-relative file and line references, a concrete explanation, and a reproduction or test where practical. Distinguish defects from suggestions and unresolved design questions.
- Do not modify the implementation, push fixes, or merge the PR unless separately authorized.
- **Post the review outcome as a comment on the target GitHub pull request after completing the review, even when no actionable findings are identified.** A chat-only report does not complete the review. Use a PR review or PR conversation comment, and include the overall conclusion, findings or absence of findings, verification results, and remaining risks.
- Follow the Security and Privacy rules when posting. If posting is unavailable, report that limitation and provide a sanitized comment draft; do not claim that it was posted.
