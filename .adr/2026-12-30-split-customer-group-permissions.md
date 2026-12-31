# Split customer-group permissions into view, save and delete

- Date: 2026-12-30
- Status: Accepted

## Context

The module protected every route, grid, form action and export with the single native resource `Magento_Customer::group`. Administrators who may only look at customer groups, or who may edit but not delete, could not be modelled. Native Magento screens and roles must keep working.

## Decision

`etc/acl.xml` adds three resources nested under `Magento_Customer::group`: `Loki_AdminCustomerGroup::group_view`, `::group_save` and `::group_delete`.

- View: grid, listing data source, form (read), menu item, CSV export.
- Save: create form, form save, and later duplicate, inline edit and bulk tax class change.
- Delete: form delete, row delete, bulk delete.

Every module controller extends `AbstractGroupAction`, which requires the view resource in addition to the controller's own `ADMIN_RESOURCE`, so write permissions never work without view. The edit controller requires save when no group is requested (create form). `GroupProvider` authorizes each operation against its own child. The layout passes the three resources to the Loki form (`acl_resource`, `save_acl_resource`, `delete_acl_resource`) and the grid; the Loki grid and form hide the add button, mass actions, row actions and form buttons the administrator cannot use. Mass actions are defined as layout block argument `mass_actions` with an `acl_resource`, because the shared grid does not read an ACL resource from UI listing mass actions. The listing's actions column is a subclass of the core `GroupActions` that removes the delete row action without the delete resource. The core delete URL is rewritten to the module's own `delete` controller so the row action is checked against the delete resource instead of the parent only.

Native Magento controllers keep checking `Magento_Customer::group` only.

A data patch (`Setup/Patch/Data/MigrateGroupPermissions`) copies the permission row of `Magento_Customer::group` to the three new resources for each role that does not have rows for them yet.

## Consequences

- Core ACL loading denies resources that have no row for roles that carry any deny row (any role saved from the role editor), regardless of the parent. Without the data patch, such existing roles would lose access to the Loki screens after upgrading, so inheritance alone cannot be relied upon. Super-administrator roles ("all resources") need nothing.
- Roles saved afterwards get explicit allow or deny rows for each child in the role editor, under Customers > Customer Groups.
- Roles can grant delete without save, or save without delete. Neither works without view.
- The native Magento Customer Groups screens stay available to any role holding the parent resource, whatever its Loki children say. Remove the parent resource to take the native screens away.

## Upgrade notes

Run `bin/magento setup:upgrade`. Review roles in System > Permissions > User Roles when you want to restrict save or delete in the Loki screens. Custom code that checked `Magento_Customer::group` for Loki actions should check the child resources.

## Scope of the restriction (clarified 2026-12-31)

The resources restrict the Loki screens only. The role editor stores the parent of every ticked resource, so a role that holds a Loki child also holds `Magento_Customer::group`, and the native controllers (`customer/group/save`, `delete`, `inlineEdit`, ...) accept it. No plugin on the native controllers is added, because the native screens must stay unchanged. The resource titles say "(Loki screens only)", and the README and the story state that a role that must not write groups at all must not hold the native resource. Without the save permission the form of the Loki screen renders its fields read-only.
