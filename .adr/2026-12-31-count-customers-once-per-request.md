# Count the customers of a group once per request and load the grid plugin lazily

- Date: 2026-12-31
- Status: Accepted

## Context

A form delete request counted the customers of the same group twice (once for the confirmation text, once for the result message), and the edit form counted them for every group, also when the count is never shown. Each count is a scan of `customer_entity` (no index on `group_id` in core). The delete impact plugin is declared on the shared grid view model, so its dependencies were built for every Loki grid in the admin.

## Decision

- `CustomerCounter` remembers the counts it has read, per group, until the end of the request (`ResetAfterRequestInterface` clears it for long-running processes). Only groups that are not known yet are queried.
- The form does not count customers for groups that core protects (NOT LOGGED IN and the default group of a store) or for an administrator without the delete permission: no delete button is shown, so the confirmation text is not needed.
- `GridDeleteImpact` gets lazy proxies for the params builder, the filtered collection and the default groups, so they are only created for the customer group grid.
- The cell template of the customer count asks the view model factory for the shared view model instead of creating one per row.

## Consequences

- The delete request scans `customer_entity` once instead of twice. The number is as old as the first read of the request; customers created in between are moved without being counted (already the case before).
- On the grid, a filtered set that spans several pages still builds a second listing and runs the aggregate twice (the page query and the bounded counts of the delete impact). Folding both into one query would need a separate count map that the collection also reads; not done, because the grid then loads in about two scans of `customer_entity` only for shops with more groups than one page and with delete permission.
- Without the core index on `customer_entity.group_id`, every count scans the whole table. The module does not ship an index on a core table; see the README for the index that large shops can add.
