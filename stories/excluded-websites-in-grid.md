%title: See and filter excluded websites in the grid
%status: pending
---

**As a** shop administrator,  
**I want to** see which websites each group is excluded from and filter on that,  
**So that** I do not have to open every group to review website exclusions.

## Acceptance Criteria

### when-viewing-the-grid

**Given** groups with and without excluded websites  
**When** I open the Loki grid  
**Then** the Excluded Website(s) column shows the website names per group, and shows "None" for groups without exclusions (the CSV export leaves them empty).

### when-filtering-by-a-website

**Given** groups that exclude different websites, some more than one  
**When** I filter on a website  
**Then** every group that excludes that website is listed exactly once, combined with search, sorting and paging.

### when-sorting

**Given** the Excluded Website(s) column  
**When** I look for a sort control  
**Then** there is none, because a group can exclude several websites and has no single value to sort on.

### when-exporting

**Given** groups with excluded websites  
**When** I export to CSV  
**Then** the Excluded Websites column lists the website names, safe for spreadsheets.
