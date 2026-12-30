%title: Change the tax class of several groups at once
%status: pending
---

**As a** customer-group administrator,  
**I want to** set one tax class on all selected groups,  
**So that** a tax change does not need one form per group.

## Acceptance Criteria

### when-choosing-a-tax-class-for-the-selection

**Given** selected groups (or select all with exclusions and a filter) and permission to save groups  
**When** I choose Actions, Change Tax Class and one of the customer tax classes and confirm  
**Then** every selected group gets that tax class  
**And** names and excluded websites are unchanged  
**And** the NOT LOGGED IN group takes part with its name kept.

### when-some-groups-cannot-be-changed

**Given** a selection with groups already using the tax class or no longer existing  
**When** the action runs  
**Then** the changed groups are reported as a success, the unchanged ones as a notice and the failed ones as individual errors with their ID.

### when-the-selection-is-larger-than-one-request-handles

**Given** a selection of more than 500 groups  
**When** the action runs  
**Then** the first 500 groups are processed  
**And** the others are listed in a notice that tells me to run the action again.

### when-the-request-is-not-valid

**Given** an unknown or non-customer tax class, no selection, malformed ids, an invalid form key or a GET request  
**When** the endpoint is called  
**Then** nothing is changed and an error says why.

### when-bulk-tax-class-is-not-authorized

**Given** a role without permission to save groups  
**When** it views the grid or calls the endpoint  
**Then** the menu entry is not offered and the endpoint refuses.
