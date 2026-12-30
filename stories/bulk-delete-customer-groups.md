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

### when-the-confirmation-states-the-reassigned-customers

**Given** selected groups that hold customers, including a selection of all groups across several pages with some groups excluded  
**When** I choose the delete action  
**Then** the confirmation states how many customers will be reassigned to the default group and names that group, without counting protected groups that will be kept  
**And** the count follows later changes of the selection and is still correct for the whole filtered set.

### when-the-selection-is-larger-than-one-request-handles

**Given** a selection of more than 500 groups, or groups holding together more than 5000 customers  
**When** I confirm bulk deletion  
**Then** the first groups are deleted within 500 groups and 5000 moved customers per request  
**And** the groups that were not processed are listed in a notice that tells me to run the action again  
**And** a group with more than 5000 customers is refused with a message and kept.

### when-the-result-states-the-moved-customers

**Given** a deletion that removed groups holding customers  
**When** the result is shown  
**Then** a message states how many customers were moved to the default group, also when the number is zero  
**And** the same holds for the single group deleted from the grid row action or from the form, whose confirmation also states the number of customers that will be reassigned.
