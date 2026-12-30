%title: Manage customer groups in Loki
%status: pending
---

**As a** customer-group administrator,  
**I want to** create and edit groups using a Loki-native form,  
**So that** I can complete group management without leaving the Loki interface.

## Acceptance Criteria

### when-creating-a-group

**Given** I have customer-group permissions  
**When** I enter a valid group name, customer tax class and excluded websites and save  
**Then** the group is persisted with those values and I return to the Loki grid.

### when-editing-a-group

**Given** an existing customer group  
**When** I change its permitted values and save  
**Then** reopening the group shows the saved values.

### when-input-is-invalid

**Given** the create or edit form  
**When** I submit invalid group data  
**Then** Magento validation rejects the change and a useful error is displayed.

### when-returning-to-the-grid

**Given** I opened a group from the Loki grid  
**When** I use Back, successfully save, or successfully delete  
**Then** I return to the Loki grid.

### when-using-native-magento

**Given** I opened the native Magento customer-group interface  
**When** I create, edit, save, return or delete there  
**Then** the native Magento journey is unchanged.

### when-deleting-a-protected-group

**Given** a group protected by Magento business rules  
**When** I open it in the Loki form or attempt to delete it  
**Then** the form offers no Delete button, a deletion request is rejected and the group remains.

### when-cancelling-single-group-deletion

**Given** an existing group open in the Loki form  
**When** I choose Delete and cancel the confirmation identifying that group  
**Then** no deletion request is submitted, the group remains and focus returns to the Delete control.

### when-access-is-not-authorized

**Given** a user without customer-group permissions or an invalid write request  
**When** the user requests group data or submits changes  
**Then** server-side authorization or request validation denies access without changing groups.
