# Inline editing of the group name and tax class

- Date: 2026-12-30
- Status: Accepted

## Context

Loki_AdminComponents offers opt-in inline editing for listings that come from a UI component: `editorConfig` on the columns and an `editor` on a column make the shared `ui_inline_edit.phtml` cell post `items[<id>][<column>]` for all editable columns plus the index field to the configured `saveUrl` and expect the core JSON (`messages`, `error`).

## Decision

- The listing XML enables the editor for `customer_group_code` (text) and `tax_class_id` (select, options of the listing) and points `saveUrl` at `loki_customer_group/index/inlineEdit`. Nothing in Loki_AdminComponents is changed.
- `InlineEdit` is a POST controller (save resource, form key) that returns the MUI JSON. `InlineEditInput` (pure) accepts at most 100 items, only numeric group IDs as keys, only the fields `customer_group_code`, `tax_class_id` and the index field `customer_group_id` (which must equal the key), scalar values of at most 255 characters.
- `Group\InlineEdit` applies each group separately, fills a missing field from the stored group, skips unchanged values and prefixes errors with `[ID: n]`. It saves through `GroupSaver`, the same service as the form, so names, tax classes and Magento's checks are validated in one place; websites are not passed, so the exclusions stay.
- NOT LOGGED IN: a different name is refused with an error (the form disables the field; the shared editor cannot do that per row); the tax class can be changed.
- A plugin on `GridViewModel::getCellTemplate` falls back to the read-only cell without the save resource, so view-only roles do not get editors; the endpoint checks the permission on its own.

## Consequences

- The shared editor opens on double-click or with Enter on an Edit button in the cell (a release of Loki_AdminComponents that contains the keyboard operation is required for the button), and Escape cancels. It shows errors with `alert()`, and the editing input has no accessible name while the cell is being edited. These are gaps of Loki_AdminComponents (reported, not patched here); see Known limitations in the README.
- A rename that Magento rejects leaves the stale name in Magento's in-process group registry for the rest of the request; this has no effect on the database or on later requests.
