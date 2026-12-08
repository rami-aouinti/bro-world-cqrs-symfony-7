# Communication dependency audit policy

The communication quality workflow checks locked dependencies for security advisories and abandoned packages on every relevant change. Composer runs in report mode for abandonment only, then scripts/check-communication-audit.py enforces the exact legacy Broadway allowlist. Advisories, audit errors, unexpected report shapes and newly abandoned packages remain blocking. No advisory ignore rules are added.

The four Broadway packages are existing CQRS/event sourcing dependencies with no suggested replacement in the December 8, 2026 audit. Their abandonment remains visible as CI warnings. Review this temporary exception before 2027-03-01; after that date the gate fails until the dependencies or policy are explicitly reviewed. Plan a maintained replacement or internal adapter, with event-store compatibility, replay and migration tests. This is not a claim that the packages are safe or supported.
