%title: Edit a customer group in the grid
%status: pending
---

**As a** customer-group administrator,  
**I want to** change the name or the tax class of a group directly in its grid row,  
**So that** small corrections do not need the form.

## Acceptance Criteria

### when-editing-the-name-or-the-tax-class

**Given** a group and permission to save groups  
**When** I open the editor of its Group or Tax Class cell (double-click, or Enter on the Edit button of the cell), change the value and save  
**Then** the group is saved with Magento's own validation and the grid shows the new value  
**And** the excluded websites of the group are unchanged.

### when-the-value-is-not-valid

**Given** an empty or too long name, a name that already exists or an unknown tax class  
**When** I save the cell  
**Then** nothing is changed and an error with the group ID tells me why.

### when-editing-the-guest-group

**Given** the NOT LOGGED IN group  
**When** I change its tax class  
**Then** it is saved  
**And** a change of its name is refused with an error.

### when-inline-editing-is-not-authorized

**Given** a role without permission to save groups, a request without a valid form key, a GET request or malformed items  
**When** the inline edit endpoint is called  
**Then** nothing is changed, and the role sees no cell editors in the grid.
