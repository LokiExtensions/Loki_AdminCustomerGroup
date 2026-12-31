# Loki_AdminCustomerGroup

<!-- badges.specs.start -->
<div class="github-specs-badges">

![Magento version](https://img.shields.io/badge/Magento-2.4.6%20%7C%202.4.9-orange)
![PHP version](https://img.shields.io/badge/PHP-8.2%E2%80%938.5-777BB4)
![License](https://img.shields.io/badge/License-OSL--3.0-blue)
![Latest Version](https://img.shields.io/packagist/v/loki/magento2-admin-customer-group)

</div>
<!-- badges.specs.end -->


An alternative customer-group management interface at **Customers > Customer Groups (Loki)**, built with [Loki Admin Components](https://github.com/LokiExtensions/Loki_AdminComponents).

## Features

- Loki-native create and edit forms for group name, customer tax class and website exclusions.
- Magento's customer-group validation and protected-group deletion rules.
- Keyword search matching partial group names **or displayed tax-class names**, combined with column filters, sorting and paging.
- CSV export of **all filtered rows**, not just the current page, in the current sort order. Columns are ID, group name, tax-class name, customers and excluded websites; spreadsheet-sensitive values are exported as text.
- A **Customers** column with the number of customers per group: sortable, filterable by range, included in the export and linking to the customer grid filtered on that group.
- An **Excluded Website(s)** column with a website filter and in the export. It is not sortable: a group can exclude several websites.
- Confirmed bulk deletion of selected groups, with partial success and individual rejection messages for groups Magento does not allow deleting. One request deletes at most 500 groups and moves at most 5000 customers (see **Request limits**).
- **Change Tax Class** as a bulk action: one sub-action per customer tax class sets it on the selected groups (also select all with filters and exclusions); names and excluded websites stay. Groups that already use the tax class are reported as a notice.
- **Inline edit** of the group name and the tax class in the grid (shared editor of Loki Admin Components: double-click a cell or press Enter on its Edit button, Escape cancels; the keyboard operation needs a Loki Admin Components release that contains it, see the required version in `composer.json`), saved by the same service as the form. The name of NOT LOGGED IN cannot be changed, its tax class can. The editors are not offered without the save permission, and the form fields are read-only (disabled) for a role without the save permission.
- **Duplicate** a group from the row actions or the form: the copy gets the tax class and excluded websites of the original and the name "Copy of X" ("Copy of X (2)", "(3)" and so on when taken, up to 99 copies of one group; the original name is shortened to stay within 32 characters). The taken names are read with one query, the repository decides on uniqueness. The form button copies the stored group, not unsaved changes. NOT LOGGED IN can be copied; the copy is a normal group.
- **Delete impact**: the confirmation of a single and of a bulk deletion states how many customers will be reassigned to the default group and names it; with *select all* (also across pages and with exclusions) the number covers the whole filtered set, without the protected groups. The result messages state how many customers were moved. Over 1000 filtered groups the bulk confirmation falls back to a text without a number.

The module defines `loki_customer_group_listing`, reusing Magento's customer-group collection and the shared listing infrastructure. It retains the core `customer_group_listing` bookmark namespace. Keyword search, export and bulk deletion are module-specific additions, not capabilities supplied by the core listing.

Loki forms return to the Loki grid after Back, successful Save or Delete. The native **Customers > Customer Groups** interface remains available and retains its own forms and navigation.

## Request limits

Core moves the customers of a deleted group one by one, so one web request is bounded:

- A bulk deletion or bulk tax class change processes **at most 500 groups**. The rest is not processed and listed in a notice: run the action again.
- A deletion moves **at most 5000 customers** to the default group per request. A group with more customers than that is refused with a message and kept (also when deleted from its form); move some customers to another group in the customer grid first. Groups that would exceed the rest of the budget are skipped, later smaller ones still run.
- Selections are accepted up to 10000 groups (and 10001 for *select all*), but only the first 500 are processed.

Every group save, also by inline edit or bulk tax class change, marks the price index (`catalog_product_price`) as invalid, and deleting a group does the same for the catalog price rules; Magento rebuilds them with the `indexer_reindex_all_invalid` cron job. On a large catalog a bulk tax class change therefore leads to a reindex.

## Performance on large shops

- The **Customers** column counts the rows of `customer_entity` per group in one aggregated query on every grid load. Core has no index on `customer_entity.group_id`, so that query scans the table (measured at 1 million customers: about 650 ms, against 357 ms with an index). The module does not ship an index on a core table. Shops with millions of customers can add one in a project module:

  ```xml
  <table name="customer_entity">
      <index referenceId="CUSTOMER_ENTITY_GROUP_ID" indexType="btree">
          <column name="group_id"/>
      </index>
  </table>
  ```

  It also speeds up the count in the delete confirmation and the reassignment that core runs when a group is deleted.
- Counts are read once per request. A filtered set that spans several pages is counted a second time for the delete confirmation (only with the delete permission and up to 1000 groups).
- The edit form counts customers only for groups that can be deleted and only with the delete permission.

## Installation

Requires Loki Admin Components **1.7.0 or newer within 1.x**: it contains the keyboard-operable grid menus, the accessible inline editor and the range filter fixes this module relies on.

```bash
composer require loki/magento2-admin-customer-group
bin/magento module:enable Loki_AdminCustomerGroup
bin/magento setup:upgrade
bin/magento cache:clean
```

## Permissions
The module adds three resources under **Customers > Customer Groups** in the role editor, nested below the core `Magento_Customer::group`:

| Resource | Allows |
|---|---|
| `Loki_AdminCustomerGroup::group_view` | Menu item, grid, search, filters, form (read-only) and CSV export |
| `Loki_AdminCustomerGroup::group_save` | Create, save, duplicate, inline edit and bulk change the tax class of groups |
| `Loki_AdminCustomerGroup::group_delete` | Delete a group from the form or the grid and bulk delete |

Save and delete need the view resource as well. The Loki grid and form hide buttons and actions that the administrator may not use; the server checks every request independently. Write requests also require a valid admin form key.

`setup:upgrade` copies the permission of `Magento_Customer::group` to the three resources for existing roles, so these roles keep their access. Magento itself denies a resource without a stored rule for any role that has an explicit deny rule, which is why this copy is needed. 

**Scope of the restriction:** the three resources restrict the **Loki screens only** (`loki_customer_group/*`). The native **Customers > Customer Groups** screens and their routes (`customer/group/save`, `delete`, `inlineEdit`, ...) check `Magento_Customer::group` only and are not changed by this module. The role editor stores the parent resource of every resource that is ticked, so a role that holds `group_view` also holds `Magento_Customer::group` and can still use the native screens, including saving and deleting there. Treat the split as a restriction of the Loki screens; a role that must not change or delete groups at all must not hold `Magento_Customer::group` (and with it, no Loki resource either).

A role that works with the grid also needs the resource of Loki Components (`Loki_Components::index`): without it every grid refresh (search, sort, filter, paging) returns HTTP 403.

## Known limitations

- **Native screens:** see Permissions: the save and delete resources do not restrict the native customer group screens.
- **Shared components (Loki Admin Components):** these are not fixed in this module.
  - Glyph names: row checkboxes and the bulk actions menu expose icon-font characters in their accessible names.
  - Link contrast: the admin link colour of the row actions and of the Customers link is slightly below 4.5:1.
  - Row actions that post (Duplicate, Delete) are links, not buttons, so Space does not activate them.
  - An inline edit error is shown with `alert()`; with an expired session the shared editor shows a technical message until the shared fix is released.
- **Customers link:** the link to the customer grid is a GET request that stores the filter in the bookmark of the administrator. It relies on the admin secret URL key (default on).
- **Concurrent duplicates:** `customer_group_code` has no unique database key, so two simultaneous duplicates of one group can create the same name.
- **Counts:** the Customers column and the delete confirmation count `customer_entity`, which can differ from the customer grid between a customer change and the next customer grid reindex.

## Acceptance coverage

User stories and their verification mapping are in [`stories/`](stories/).
Browser tests use isolated administrator fixtures and must run only against an explicitly opted-in disposable environment; they do not reset bookmarks belonging to other administrators.

## Current status

<!-- badges.test.start -->
<div class="github-pipeline-badges">

![Static Tests](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_AdminCustomerGroup/static-tests.yml?label=static-tests)
![Unit Tests](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_AdminCustomerGroup/unit-tests.yml?label=unit-tests)
![Integration Tests](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_AdminCustomerGroup/integration-tests.yml?label=integration-tests)
![Playwright](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_AdminCustomerGroup/playwright.yml?label=playwright)
![DI Compilation](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_AdminCustomerGroup/compile.yml?label=compile)

</div>
<!-- badges.test.end -->
