# Customer count and excluded websites columns

- Date: 2026-12-30
- Status: Accepted

## Context

Administrators want to see how many customers a group holds and which websites it is excluded from without opening every group. The grid must keep its keyword search, sorting, paging, selection, bulk actions and export.

## Decision

`Grid\Collection` extends the core customer-group grid collection and replaces it in the global `etc/di.xml` data-source map.

- **Customers**: a left join on one aggregated sub-select over `customer_entity` grouped by `group_id`. One row per group, so rows never duplicate and no query runs per row. The column is a plain select expression, so sorting and range filtering work. The join is removed from the paging total query and from the bounded selection ID query unless the count is filtered.
- **Excluded websites**: the filter is an `EXISTS` sub-select on `customer_group_excluded_website`, so a group excluding several websites still appears once. The IDs for display come from one query per loaded page, limited to the loaded group IDs. Names are resolved from the website options. The column is not sortable, because a group can exclude several websites and has no single value to order by.
- The module does not add an index on `customer_entity.group_id`: a grid module must not alter a core table. Core has none (verified), so the aggregate scans the table (temporary table and filesort). Measured with 1M customers: about 650 ms without the index against 357 ms with an index-only scan. That is acceptable for an admin grid that loads once per page view.
- The count links to a module controller (`loki_customer_group/index/customers`). Magento's `customer_listing` ignores URL filter parameters (verified: `?filters[group_id]=3` shows all customers; only `?search=` is read). The controller writes the administrator's own `current` bookmark of `customer_listing` with the group filter and redirects there. It requires the view resource and `Magento_Customer::manage`, and the link is only shown with both.
- Filters and sorting accept only whitelisted fields; numeric values are at most ten digits.
- The CSV export has the columns ID, Group Name, Tax Class Name, Customers and Excluded Websites; text cells pass through the spreadsheet formula guard.

## Consequences

- Every grid load aggregates `customer_entity` with a table scan. Shops with many millions of customers can add their own index on `customer_entity.group_id` in a project module; the query then becomes an index-only scan.
- The counts come from `customer_entity` and are always current, while the customer grid reads the `customer_grid_flat` index. Between a customer change and the next reindex of the customer grid the numbers can differ.
- Following the link sets only the group filter in the administrator's saved customer grid state and resets the page. Other saved filters, search text, columns and views stay; when other filters or search text are active, a notice says so.
- Consumers who read the grid collection class directly now get `Loki\AdminCustomerGroup\Grid\Collection`, a subclass of the former class.

## Upgrade notes

CSV consumers get two extra columns after Tax Class Name.
