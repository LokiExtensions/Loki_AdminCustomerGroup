# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - 31 December 2026
### Added
- Permissions to view, save and delete customer groups, nested under the existing customer group permission. A data patch copies each role's existing access to the new permissions on setup:upgrade. They restrict the Loki screens only, not Magento's native customer group routes.
- Customer count column that links to the customer grid filtered on that group, keeping the other filters of that grid.
- Excluded websites column and filter, also in the CSV export.
- Deleting a group, from the form or in bulk, states how many customers will be moved to the default group.
- Duplicate a group from the grid or the form, with its tax class and website exclusions.
- Edit the group name and tax class inline in the grid.
- Change the tax class of selected groups in bulk, with a result per group.

### Changed
- Requires Loki Admin Components 1.7.0 or newer.
- A bulk request handles at most 500 groups and moves at most 5000 customers; larger requests are refused with a message.
- Groups without save permission get a read-only form.

### Fixed
- The form no longer offers Delete for the default customer group.
- The 11th and later copy of a group can be created.
- A bad excluded websites filter shows a message instead of an error.
- The customer count link reads correctly for a single customer, and an empty websites cell reads "None".

## [0.1.0] - 30 December 2026
### Added
- Loki-native form to create and edit customer groups: name, tax class and website exclusions. Magento's own validation and protection of reserved groups still apply.
- Deleting a group from the form asks for confirmation first. Back, Save and Delete return to the Loki grid.
- Keyword search on the grid, matching partial group names or tax-class names, combined with the column filters.
- CSV export of all filtered rows in the current sort order, with spreadsheet formula protection.
- Bulk delete of selected groups with a confirmation and a per-group result. Protected groups are kept and reported.

### Changed
- Requires Loki Admin Components 1.4.0 or newer.
- Create and edit links in the Loki grid now open the Loki form. The native Magento screens are unchanged.

### Fixed
- The README claimed keyword search before it existed. It now describes the real features.
