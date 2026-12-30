%title: Duplicate a customer group
%status: pending
---

**As a** customer-group administrator,  
**I want to** create a copy of a group in one step,  
**So that** I can start a new group from the tax class and website exclusions of an existing one.

## Acceptance Criteria

### when-duplicating-from-the-grid

**Given** a customer group and permission to save groups  
**When** I choose Duplicate in the actions of its grid row  
**Then** a new group named "Copy of" followed by the original name is created with the same tax class and the same excluded websites  
**And** a message names the new group and its ID, and the grid stays open.

### when-duplicating-from-the-form

**Given** I opened a saved group in the form  
**When** I choose Duplicate  
**Then** the stored group is copied like in the grid and the form of the new group opens  
**And** the original group is unchanged.

### when-the-name-is-taken

**Given** a group named "Copy of X" already exists  
**When** I duplicate X again  
**Then** the copy is named "Copy of X (2)", then "(3)" and so on  
**And** the name never exceeds 32 characters: a long original name is shortened, the prefix and number are kept.

### when-many-copies-exist

**Given** a group that already has eleven copies, "Copy of X" to "Copy of X (11)"  
**When** I duplicate it again  
**Then** the copy is named "Copy of X (12)"  
**And** when all 99 numbered names are taken, nothing is created and I am told that no unique name was found.

### when-duplicating-a-protected-group

**Given** the NOT LOGGED IN group  
**When** I duplicate it  
**Then** a normal group "Copy of NOT LOGGED IN" is created with the same tax class and no excluded websites, and the original stays protected.

### when-duplication-is-not-authorized

**Given** a role without permission to save groups, a request without a valid form key or a GET request  
**When** it asks for a duplicate  
**Then** no group is created, and the Duplicate controls are hidden for the role.
