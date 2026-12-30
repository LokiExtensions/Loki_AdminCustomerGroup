# Duplicate a customer group through one endpoint

- Date: 2026-12-30
- Status: Accepted

## Context

Administrators want to start a group from an existing one. Loki_AdminComponents has a form action `duplicate`, but it expects the provider to implement `duplicateItem()`, always adds the untranslated message "Item has been duplicated", redirects to a URL fixed before the action runs, and cannot name the new group. The grid also needs a row action, which has no form action.

## Decision

- One POST controller `loki_customer_group/index/duplicate` serves the grid row action (`post`) and the form button. It requires the save resource, a form key and a valid group ID, and reports the new group's name and ID. `open=1` makes it redirect to the edit page of the copy, otherwise to the grid. The built-in form action is not used.
- `GroupDuplicator` reads the group (Magento adds the excluded websites to the loaded group) and saves a new one through `GroupSaver`, the validation and save service that `GroupProvider::saveItem` now delegates to as well, so there is one place that validates names, tax classes and websites.
- `DuplicateName` is pure: "Copy of X", "Copy of X (2)", ... , never longer than the 32-character group code, shortening X and not the prefix or the number, cutting by character (multibyte safe) and comparing names case-insensitively. The prefix is stored data and is not translated.
- Uniqueness is decided by Magento: `customer_group_code` is not a unique key in the database, the repository checks it on save and throws `InvalidTransitionException` ("Customer Group already exists."). The duplicator reads the taken names first (see the ADR on prefetching copy names) and, when a save is still rejected, adds that name and asks for the next one.
- NOT LOGGED IN can be copied. Core only protects the original (no rename, no delete); a copy is a normal group without excluded websites (core does not allow them for group 0).
- The form button is rendered only for an existing group and with the save resource. It submits a native form POST (form key from `window.FORM_KEY`).

## Consequences

- The form button duplicates the stored group, not unsaved changes in the form.
- A rejected save rolls back its own transaction; integration tests that provoke a name clash must run without `DbIsolation`.
- Name matching in `DuplicateName` is by lower-case comparison; accent-insensitive collisions are caught by the repository retry.
