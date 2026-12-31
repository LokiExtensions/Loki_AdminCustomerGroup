%title: See how many customers each group has
%status: pending
---

**As a** shop administrator,  
**I want to** see, sort and filter the number of customers per group and jump to those customers,  
**So that** I can judge the impact of a group before I change or delete it.

## Acceptance Criteria

### when-viewing-the-grid

**Given** groups with different numbers of customers  
**When** I open the Loki grid  
**Then** a Customers column shows each group's count, and groups without customers show 0.

### when-the-count-is-a-link

**Given** a group with customers and the permission to manage customers  
**When** I read the Customers cell  
**Then** the count is a link named "Show 1 customer of group X" or "Show N customers of group X" according to the number.

### when-sorting-by-customers

**Given** groups with different numbers of customers  
**When** I sort the grid by the Customers column in either direction  
**Then** the groups are ordered by their customer count.

### when-filtering-by-customer-count

**Given** groups with different numbers of customers  
**When** I filter on a from/to range of customers  
**Then** only groups inside the range remain and the paging total matches.

### when-opening-the-customers-of-a-group

**Given** a group with customers and permission to manage customers  
**When** I select its customer count  
**Then** the customer grid opens with the filter Group set to that group, and the link is not offered for empty groups or without that permission.

### when-exporting

**Given** a filtered or sorted grid  
**When** I export it to CSV  
**Then** the file has the columns ID, Group Name, Tax Class Name, Customers and Excluded Websites.
