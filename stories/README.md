# Acceptance verification map

The stories describe acceptance criteria, not a claim that every supported platform combination has been executed.

| Story/scenarios | Automated coverage |
|---|---|
| Manage: create/edit, validation, website exclusions, guest protection | `Test/Integration/Form/GroupProviderTest.php` |
| Manage: bind edits to the requested group, including group ID zero | `Test/Unit/Form/GroupRepositoryTest.php`, `Test/Eris/GroupIdentifierTest.php` |
| Manage: server-side group authorization | `GroupProviderTest.php`, inherited backend-controller ACL tests |
| Permissions: nesting of view/save/delete under the native resource, per-endpoint checks, hidden controls | `Test/Integration/Acl/AclSplitTest.php`, `Test/Integration/Controller/Adminhtml/Index/*RoleTest.php`, `Test/Unit/Ui/Component/Listing/Column/GroupActionsTest.php` |
| Permissions: migration of existing roles, explicit deny rows, idempotence | `AclSplitTest.php` |
| Search: partial group or tax-class name, combined filters | `Test/Integration/Grid/GridTest.php::testKeywordMatchesGroupOrTaxNameAndCombinesWithFilters` |
| Search: literal wildcard handling and malformed input | `Test/Unit/Grid/KeywordFilterTest.php`, `Test/Unit/Grid/QueryParametersTest.php` |
| Export: every filtered row, sorting, fixed columns, CSV escaping | `GridTest.php::testExportIncludesEveryFilteredRowInSortOrderAndFixedSafeColumns` |
| Export: groups sharing a sort value appear exactly once across pages | `GridTest.php::testExportSortedByTiedTaxClassListsEachGroupExactlyOnce` |
| Bulk delete: bounded retrieval of an entire filtered selection | `GridTest.php::testIdRetrievalIsBoundedAndHonoursExclusions` |
| Grid: native listing data source remains registered | `GridTest.php::testModuleListingRegistrationKeepsTheNativeListingDataSource` |
| Export: spreadsheet-safe values | `Test/Unit/Grid/CsvCellTest.php`, `Test/Eris/GridSafetyTest.php` |
| Export: permission, form key and HTTP method enforcement | `Test/Integration/Grid/ExportControllerTest.php` |
| Bulk delete: individual success/rejection and core protections | `GridTest.php::testDeletionPreservesCoreProtectedGroupsAndContinues`, `Test/Unit/Grid/BulkDeleteTest.php` |
| Bulk delete: input normalization and invalid selection rejection | `Test/Unit/Grid/SelectedIdsTest.php`, `Test/Eris/GridSafetyTest.php` |
| Bulk delete: permission, form key, HTTP method and messages | `Test/Integration/Grid/MassDeleteControllerTest.php` |
| Delete a single group from the grid: permission, form key, HTTP method, protected group | `Test/Integration/Grid/DeleteControllerTest.php` |

Browser verification belongs in `Test/Playwright/` and must exercise the rendered controls, confirmations, navigation, bookmarks, downloads and persisted results. Run it only against a disposable environment with isolated fixtures.
