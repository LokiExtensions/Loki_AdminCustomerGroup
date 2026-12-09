# Loki_AdminCustomerGroup

**A drop-in alternative for the Customer Groups grid in the Magento 2 Admin Panel (**Customers > Customer Groups (Loki)**), built with [Loki Admin Components](https://github.com/LokiExtensions/Loki_AdminComponents) instead of the KnockoutJS-based UI components.**

The grid is driven by the core UI component `customer_group_listing`: columns, filters, keyword search, sorting, paging, row actions and the toolbar button come from that listing, and the Loki grid shares its bookmarks with the core grid. Editing a customer group opens the core edit page, because that page is not a UI component.

## Installation
```bash
composer require loki/magento2-admin-customer-group
bin/magento module:enable Loki_AdminCustomerGroup
```

## Permissions
The grid requires the ACL resource `Magento_Customer::group`, like the core grid.
