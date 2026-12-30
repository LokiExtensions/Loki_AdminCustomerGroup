# State how many customers a deletion reassigns

- Date: 2026-12-30
- Status: Accepted

## Context

Magento moves the customers of a deleted group to the default group. Administrators had no way to see how many customers a deletion affects, neither before nor after. The bulk action can select all groups across pages with exclusions, so the grid cannot count from the rows it shows. No new endpoint is wanted.

## Decision

- **Counting for results**: `BulkDelete` reads the customers of the affected groups with one grouped query (`CustomerCounter`, over `customer_entity.group_id`, at most the 10000 selected IDs) before the first deletion and adds up the counts of the groups that were actually deleted. `DeleteReport` writes the per-group messages and one message with the number moved; it is shared by the grid row action and the bulk action. `GroupProvider::deleteItem` does the same for the form.
- **Confirmation of the form**: `GroupProvider::getItem()` adds `delete_confirmation` to the item. The layout lists it in `additional_item_data`, and `GroupViewModel` moves it into `deleteConfirmationMessage`.
- **Confirmation of the bulk action**: the static `confirm` of the layout mass action stays as the fallback text. A plugin on `GridViewModel::getJsData` (only for this grid, only with the delete permission) adds `deleteImpact`: the customer count of every group of the *filtered* set, the protected group IDs (NOT LOGGED IN and the default group of every store) and the confirmation texts for none, one and many customers. The counts come from the rows of the page when the page holds the whole set, otherwise from one bounded query on the listing's own select (`Collection::getBoundedCounts`), so it honours search and filters exactly like `MassDelete`. Above 1000 groups no counts are sent.
- A mixin registered with `LokiComponentExtender` on `LokiAdminGridComponent` computes the number from the selection (selected IDs, or all filtered groups minus the excluded ones, minus protected groups) and writes the text into `data-confirm` of the delete button just before the shared `massAction` runs. The shared grid templates and the Loki_AdminComponents repository stay untouched.
- Texts live in one pure class (`ReassignmentText`) so they are translatable and unit tested.

## Consequences

- The grid view adds one bounded query per render when the filtered set is larger than the page, plus the aggregate of the listing itself.
- The default group is looked up for the admin store scope. Core assigns customers to the default group of their own store; with different defaults per store the group named in the text can differ for some customers, but the number of customers moved does not.
- The plugin and the mixin depend on the `massAction` method and the `data-confirm` attribute of the shared grid component. A change there needs a follow-up.
- The count is taken before the deletion; customers created in between are moved without being counted.
