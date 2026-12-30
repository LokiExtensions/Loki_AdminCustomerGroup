# Bulk change of the tax class

- Date: 2026-12-30
- Status: Accepted

## Context

The grid offered a bulk deletion only. Changing a tax class for many groups meant opening each form. The mass actions of Loki_AdminComponents are layout arguments; the options of the tax class are data of the shop and cannot be listed statically.

## Decision

- `Grid\TaxClassMassAction` extends the shared `MassAction` and is registered as an object item in `mass_actions`. It has no URL of its own and builds one sub-action per customer tax class (`Magento\Tax\Model\TaxClass\Source\Customer`) with the URL `loki_customer_group/index/massTaxClass` and a `tax_class_id` parameter, so new tax classes appear without configuration. Its `acl_resource` is the save resource, so other roles do not see it.
- `MassTaxClass` is a POST controller (save resource, form key). `Grid\MassSelection` resolves the ids (explicit selection, or the filtered set minus exclusions, bounded to 10001); it is extracted from `MassDelete`, which uses it as well.
- `BulkTaxClass` validates the tax class against the customer tax class options before loading any group, then changes each group separately through `GroupSaver` (no websites passed, so exclusions stay) and returns changed, unchanged and failed groups. `TaxClassReport` turns that into success, notice and error messages.

## Consequences

- A partial failure never blocks the other groups.
- The selection-error text of the bulk deletion is now "Select customer groups first." for both actions.
