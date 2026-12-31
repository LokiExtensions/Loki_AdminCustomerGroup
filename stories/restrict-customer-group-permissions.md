%title: Restrict customer-group permissions
%status: pending
---

**As a** shop owner,  
**I want to** grant view, save and delete rights for customer groups separately,  
**So that** staff can see groups without being able to change or remove them.

## Acceptance Criteria

### when-a-role-may-only-view

**Given** a role with the view permission and without save and delete  
**When** the administrator opens the Loki grid and a group  
**Then** the data is shown without add button, save button, delete button, row delete or bulk delete, the form fields are read-only, and save, delete and create requests to the Loki routes are rejected.

### when-a-role-may-save-but-not-delete

**Given** a role with view and save but without delete  
**When** the administrator opens the grid and a group  
**Then** the add and save controls are shown, the delete controls are not, and delete requests are rejected.

### when-a-role-may-delete-but-not-save

**Given** a role with view and delete but without save  
**When** the administrator opens the grid and a group  
**Then** the delete controls are shown, the add and save controls are not, and save and create requests are rejected.

### when-a-role-lacks-the-view-permission

**Given** a role with save or delete but without view  
**When** the administrator requests any Loki customer-group page  
**Then** access is denied.

### when-an-existing-role-is-upgraded

**Given** a role that was allowed the native customer-group resource before the permissions were split  
**When** the module is upgraded  
**Then** the role holds the same rights on the three new resources, and a role without the native resource has none.

### when-a-role-uses-the-native-screens

**Given** a role that holds the native resource `Magento_Customer::group` (which the role editor stores together with any of the three resources)  
**When** the administrator opens the native Customers > Customer Groups screens  
**Then** they work as in core, whatever the three resources say: the restriction applies to the Loki screens only, and the native routes stay available for as long as the role holds the native resource.
