# Loki_AdminCustomerGroup

An alternative customer-group management interface at **Customers > Customer Groups (Loki)**, built with [Loki Admin Components](https://github.com/LokiExtensions/Loki_AdminComponents).

## Features

- Loki-native create and edit forms for group name, customer tax class and website exclusions.
- Magento's customer-group validation and protected-group deletion rules.
- Keyword search matching partial group names **or displayed tax-class names**, combined with column filters, sorting and paging.
- CSV export of **all filtered rows**, not just the current page, in the current sort order. Columns are ID, group name and tax-class name; spreadsheet-sensitive values are exported as text.
- Confirmed bulk deletion of selected groups, with partial success and individual rejection messages for groups Magento does not allow deleting.

The module defines `loki_customer_group_listing`, reusing Magento's customer-group collection and the shared listing infrastructure. It retains the core `customer_group_listing` bookmark namespace. Keyword search, export and bulk deletion are module-specific additions, not capabilities supplied by the core listing.

Loki forms return to the Loki grid after Back, successful Save or Delete. The native **Customers > Customer Groups** interface remains available and retains its own forms and navigation.

## Installation

Requires Loki Admin Components **1.4.0 or newer within 1.x** for the shared CSP-compatible form infrastructure.

```bash
composer require loki/magento2-admin-customer-group
bin/magento module:enable Loki_AdminCustomerGroup
bin/magento setup:upgrade
bin/magento cache:clean
```

## Permissions
The grid, forms, export and deletion operations require `Magento_Customer::group`, like the core interface. Write requests require a valid admin form key.

## Acceptance coverage

User stories and their verification mapping are in [`stories/`](stories/).
Browser tests use isolated administrator fixtures and must run only against an explicitly opted-in disposable environment; they do not reset bookmarks belonging to other administrators.
