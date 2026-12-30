%title: Search and filter customer groups
%status: pending
---

**As a** customer-group administrator,  
**I want to** search by group name or displayed tax-class name,  
**So that** I can find groups without knowing their identifiers.

## Acceptance Criteria

### when-searching-by-partial-name

**Given** groups with different names and tax classes  
**When** I search for part of a group name  
**Then** matching groups are shown.

### when-searching-by-tax-class-name

**Given** groups assigned to customer tax classes  
**When** I search for part of a displayed tax-class name  
**Then** groups with matching tax classes are shown, together with groups whose names match.

### when-combining-search-with-filters

**Given** an active keyword search  
**When** I apply a column filter or change sorting or page  
**Then** the grid respects the keyword and column filters together, with the selected sorting and paging.

### when-restoring-a-bookmark

**Given** a saved grid view  
**When** I restore it  
**Then** its supported filters, search and sorting are restored without modifying another administrator's bookmarks.
