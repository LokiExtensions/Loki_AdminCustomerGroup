# Loki-native customer-group management

- Date: 2026-12-29
- Status: Accepted

## Context

The customer-group grid previously reused Magento listing metadata but sent editing to the native Magento form. The core customer-group listing does not supply keyword search, CSV export or bulk deletion. Administrators need these capabilities without changing native Magento journeys or weakening customer-group business rules.

## Decision

Use the reusable Loki Admin Components form infrastructure through `view/adminhtml/layout/loki_customer_group_index_edit.xml`, with module-specific `Form\GroupProvider` and `Component\Form\GroupRepository` behavior. Keep the form and grid on the module's admin routes and leave native Magento controllers unchanged.

The local `view/adminhtml/templates/script/component/group-form.phtml` component adds a confirmation identifying the group before deletion. Cancellation leaves the group unchanged and restores focus without modifying the shared form implementation.

Implement group-name or tax-class-name search and grid operations locally rather than adding customer-group-specific behavior to the shared framework. Export the entire filtered result with stable columns and spreadsheet-safe text handling. Delete selected groups individually through Magento services, preserving successful deletions while reporting rejected groups.

Use the module's `loki_customer_group_listing` configuration while retaining the `customer_group_listing` bookmark namespace.

Require Loki Admin Components 1.4.0, the first supported baseline for the shared CSP-compatible form infrastructure used here. Retain the module's existing Magento and PHP dependency constraints.

Register the module's listing data source in the global `etc/di.xml`. An `adminhtml`-scoped `collections` argument replaces, rather than extends, the array that Magento declares globally, which removes the native `customer_group_listing_data_source` handle.

Bulk selection of an entire filtered result retrieves at most 10,001 IDs with a database limit and rejects larger selections. CSV export appends the group ID as a final sort key so equal values of the requested sort cannot be duplicated or omitted between pages.

## Consequences

- Loki-origin create, edit, save, delete and Back navigation stay within the Loki interface.
- Magento remains responsible for group persistence, validation and deletion protections.
- All group operations require the customer-group admin permission; write operations validate the admin request.
- The new edit layout uses `Loki_AdminComponents::form.phtml`; customizations to native Magento customer-group form blocks do not automatically customize the Loki form.
- No new database schema or public service-contract interface is introduced.
- Consumers must upgrade Loki Admin Components to at least 1.4.0 before using this version.

## Upgrade notes

Review custom overrides of the Loki customer-group grid layout and native form customizations. Keep native customizations for the native interface, and apply corresponding Loki customizations through the new form layout where needed.
