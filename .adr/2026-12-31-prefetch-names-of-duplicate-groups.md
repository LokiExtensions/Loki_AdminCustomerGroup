# Read the taken copy names once when duplicating a group

- Date: 2026-12-31
- Status: Accepted

## Context

`GroupDuplicator` started with an empty list of taken names and learned them only from rejected saves. After ten copies of one group every further duplicate failed, although the name generator supports 99, and the Nth copy cost N-1 failed repository saves, each with its own rolled-back transaction.

## Decision

- `DuplicateName::candidates()` lists the (at most 99) names a copy of a group can get, in the order they are tried. `generate()` takes the first one that is not taken, ignoring case.
- `GroupDuplicator` reads the taken names with one bounded query: the customer group collection filtered with `IN` on exactly those candidate names, page size 99. A name that is not listed is normally saved at the first try.
- The repository stays the authority on uniqueness (`customer_group_code` has no unique database key). A name that was created between the lookup and the save is caught as `InvalidTransitionException` and the next candidate is tried, at most 5 times (`MAX_RACE_RETRIES`).
- When all 99 candidates exist, the administrator gets "A unique name for the copy could not be found." and nothing is created.

## Consequences

- A group can have up to 99 copies instead of 10, and duplicating costs one extra read instead of failed writes.
- The lookup is by exact (case-insensitive, database collation) name, so groups that merely start with "Copy of X" do not use up the bound.
- Two simultaneous duplicates of the same group can still both pass the repository check and create two groups with the same name (core limitation, no unique key).
