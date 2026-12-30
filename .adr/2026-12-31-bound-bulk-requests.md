# Bound the work of one bulk request

- Date: 2026-12-31
- Status: Accepted

## Context

Core deletes a group by loading and saving every customer of that group one by one (`Group::_afterDelete`), inside the delete transaction. A group with hundreds of thousands of customers, or a bulk deletion of thousands of groups, can run past the PHP time limit and rolls back after holding locks on `customer_entity`. Bulk tax class changes save every group through the full repository (indexer invalidation, extension attributes), and select-all can address up to 10000 groups. The selection bounds (10000 selected, 10001 from filters) limit the input, not the work.

## Decision

`Grid\RequestBudget` holds the limits of one request:

- at most **500 groups** per bulk deletion and per bulk tax class change; the groups beyond that are not processed;
- at most **5000 customers** reassigned per deletion request, using the customer counts that are read before the first deletion (`CustomerCounter`).

`BulkDelete` processes the groups in order. A group that is protected by core is passed on and refused by core, without counting against the budget. A group with more than 5000 customers is refused with a clear message and kept. A group that would push the customers moved so far over 5000 is skipped, and later smaller groups still run. `BulkTaxClass` only cuts the group list. Skipped groups are listed in one notice ("Not processed (n): #1, #2 ... run the action again") by `DeleteReport` and `TaxClassReport`, which share `IdList` for the bounded id list. The single deletion from the form goes through `BulkDelete` as well, so one group with too many customers is refused before anything is deleted.

The input bounds stay (10000 selected groups, 10001 filtered IDs); the confirmation texts keep stating the number of customers of the whole selection, because those numbers did not change.

## Consequences

- No request moves an unbounded number of customers or saves an unbounded number of groups. Deleting a very large group takes manual steps first (move customers to another group in the customer grid, in several rounds).
- A big selection takes several runs of the action; the message names what is left.
- The limits are constants, not configuration. Asking for them to be configurable is a possible later change.
- A deletion that is refused or skipped changes nothing; groups processed before it stay processed (partial success, as before).
