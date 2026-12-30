# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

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
