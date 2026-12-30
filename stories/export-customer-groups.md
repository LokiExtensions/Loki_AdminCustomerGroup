%title: Export filtered customer groups
%status: pending
---

**As a** customer-group administrator,  
**I want to** export the complete filtered result,  
**So that** I can work with the same selection outside the grid.

## Acceptance Criteria

### when-exporting-multiple-pages

**Given** filtered results spanning several grid pages  
**When** I export CSV  
**Then** every matching group is exported once in the current sort order, not only the current page.

### when-reading-export-columns

**Given** a CSV export  
**When** I open its records  
**Then** the fixed columns are ID, group name and displayed tax-class name.

### when-exporting-spreadsheet-sensitive-values

**Given** a group or tax-class name that a spreadsheet could interpret as a formula  
**When** it is exported  
**Then** the exported cell is treated as text rather than an executable formula.

### when-export-access-is-denied

**Given** a request without customer-group permission or valid request validation  
**When** it requests an export  
**Then** no customer-group CSV data is returned.
