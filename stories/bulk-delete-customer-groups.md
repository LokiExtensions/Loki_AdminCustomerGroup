%title: Delete selected customer groups
%status: pending
---

**As a** customer-group administrator,  
**I want to** delete selected groups together,  
**So that** I can remove obsolete groups while retaining protected groups.

## Acceptance Criteria

### when-cancelling-deletion

**Given** selected customer groups  
**When** I cancel the deletion confirmation  
**Then** no selected group is deleted.

### when-deleting-selected-groups

**Given** selected deletable groups and unselected groups  
**When** I confirm bulk deletion  
**Then** only the selected groups are deleted using Magento's business rules.

### when-some-groups-are-protected

**Given** a selection containing deletable and protected groups  
**When** I confirm bulk deletion  
**Then** deletable groups are removed and protected groups remain  
**And** each rejected group has an identifiable rejection outcome.

### when-deletion-is-not-authorized

**Given** a request without customer-group permission or a valid form key  
**When** it submits a bulk deletion  
**Then** no group is deleted.
