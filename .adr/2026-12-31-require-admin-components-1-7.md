# Require Loki Admin Components 1.7.0

Date: 2026-12-31

## Context
Version 1.0.0 builds on shared behaviour of Loki Admin Components that is only complete in 1.7.0: native-button grid sorting, selection and bulk menus with focus handling, an inline editor with an accessible name, focus return and a live region announcement, graceful handling of invalid inline edit responses, and range filters that survive other filters and accept the value 0. Earlier 1.x releases lack these, so the customer count filter and inline editing misbehave or are not keyboard operable.

## Decision
Raise the minimum to `^1.7.0`. The ACL split, the new columns and the mass actions do not otherwise depend on features newer than 1.4.0.

## Consequences
- Installations must upgrade Loki Admin Components to 1.7.0 or newer before upgrading this module.
- Known gaps of the shared editor (alert based inline errors, link contrast, target sizes) remain documented under Known limitations.
