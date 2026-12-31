# Acceptance verification map

The stories describe acceptance criteria, not a claim that every supported platform combination has been executed.

| Story/scenarios | Automated coverage |
|---|---|
| Manage: create/edit, validation, website exclusions, guest protection | `Test/Integration/Form/GroupProviderTest.php` |
| Manage: bind edits to the requested group, including group ID zero | `Test/Unit/Form/GroupRepositoryTest.php`, `Test/Eris/GroupIdentifierTest.php` |
| Manage: server-side group authorization | `GroupProviderTest.php`, inherited backend-controller ACL tests |
| Permissions: nesting of view/save/delete under the native resource, per-endpoint checks, hidden controls | `Test/Integration/Acl/AclSplitTest.php`, `Test/Integration/Controller/Adminhtml/Index/*RoleTest.php`, `Test/Unit/Ui/Component/Listing/Column/GroupActionsTest.php` |
| Permissions: read-only form without save, hidden cells, "None" in the excluded websites cell, singular count link | `GroupProviderTest.php::testEveryFieldIsReadOnly*`, `IndexTest.php::testTheCustomerCountLinkOfOneCustomerIsSingular`, `customer-group-permissions.spec.ts`, `customer-group-excluded-websites.spec.ts` |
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
| Customers column: count per group, zero for empty groups, sort, range filter, paging total | `Test/Integration/Grid/GridColumnsTest.php` |
| Customers column: bounded selection ids honour the count filter | `GridColumnsTest.php::testBoundedIdsHonourCountFilterAndExclusions` |
| Customers column: link to the customer grid filtered on the group | `Test/Integration/Grid/CustomersControllerTest.php`, `Test/Integration/Controller/Adminhtml/Index/IndexTest.php`, `Test/Unit/Grid/CustomerGridFilterTest.php`, `Test/Unit/ViewModel/CustomerCountLinkTest.php`, `Test/Eris/GridSafetyTest.php` |
| Excluded websites: column, filter without duplicate rows, search/sort/paging | `GridColumnsTest.php::testExcludedWebsite*` |
| Grid and export parameters: numeric filter and sort whitelist | `Test/Unit/Grid/QueryParametersTest.php`, `Test/Eris/GridSafetyTest.php` |
| Export: Customers and Excluded Websites columns | `GridColumnsTest.php::testCsvContainsCountAndSanitisedWebsiteNames`, `Test/Unit/Grid/WebsiteLabelsTest.php` |
| Delete impact: confirmation counts (selected and select-all with exclusions), moved-customer messages | `Test/Unit/Grid/ReassignmentTextTest.php`, `Test/Eris/ReassignmentTextTest.php`, `Test/Unit/Grid/DefaultGroupsTest.php`, `Test/Unit/Grid/DeleteReportTest.php`, `Test/Unit/Grid/BulkDeleteTest.php`, `Test/Unit/Plugin/GridDeleteImpactTest.php`, `Test/Unit/Form/GroupViewModelTest.php`, `Test/UnitJs/grid-delete-impact.test.mjs`, `GridColumnsTest.php::testBoundedCounts*`, `DeleteControllerTest.php`, `MassDeleteControllerTest.php`, `GroupProviderTest.php`, `IndexTest.php::testGridCarriesTheDeleteImpact*` |
| Customer counts: read once per request, skipped when no delete confirmation is needed | `Test/Unit/Grid/CustomerCounterTest.php`, `GroupProviderTest.php::testNoCustomersAreCounted*` |
| Duplicate: generated name (prefix, numbering, 32 characters, multibyte, case-insensitive), retries on a name clash | `Test/Unit/Group/DuplicateNameTest.php`, `Test/Eris/DuplicateNameTest.php`, `Test/Unit/Group/GroupDuplicatorTest.php`, `Test/Integration/Grid/DuplicateClashTest.php` (more than ten copies, all names taken) |
| Duplicate: copied tax class and exclusions, messages, redirect to the copy, guest group, form key and method | `Test/Integration/Grid/DuplicateControllerTest.php` |
| Duplicate: row action, form button and permission | `Test/Unit/Ui/Component/Listing/Column/GroupActionsTest.php`, `GroupProviderTest.php::testDuplicateButton*`, `Test/Unit/Form/GroupViewModelTest.php`, `Test/Integration/Controller/Adminhtml/Index/*RoleTest.php` |
| Shared group save (form, duplicate): exclusions kept when only name and tax class change | `GroupProviderTest.php::testSaverKeepsExclusions*` |
| Bulk tax class: result per group, tax class validation, messages | `Test/Unit/Grid/BulkTaxClassTest.php`, `Test/Unit/Grid/TaxClassReportTest.php` |
| Request budget: group cap, customers moved per request, skipped groups, refused large group | `Test/Unit/Grid/RequestBudgetTest.php`, `Test/Eris/RequestBudgetTest.php`, `Test/Unit/Grid/IdListTest.php`, `BulkDeleteTest.php`, `BulkTaxClassTest.php`, `DeleteReportTest.php`, `TaxClassReportTest.php`, `GroupProviderTest.php::testAGroupWithMoreCustomers*`, `MassDeleteControllerTest.php::testOneRequest*`, `MassDeleteControllerTest.php::testAGroupWithMoreCustomers*`, `MassTaxClassControllerTest.php::testOneRequest*` |
| Bulk tax class: dynamic sub-actions, shared selection resolver | `Test/Unit/Grid/TaxClassMassActionTest.php`, `Test/Unit/Grid/MassSelectionTest.php`, `IndexTest.php::testGridOffersOneTaxClassSubActionPerCustomerTaxClass` |
| Bulk tax class: endpoint (selected, select all, exclusions, guest group, invalid input, form key, GET) | `Test/Integration/Grid/MassTaxClassControllerTest.php`, `Test/Integration/Controller/Adminhtml/Index/*RoleTest.php` |
| Inline edit: input shape, ids, bounds | `Test/Unit/Group/InlineEditInputTest.php`, `Test/Eris/GridSafetyTest.php::testInlineEditAcceptsOnlyTheDocumentedFieldsAndIds` |
| Inline edit: per-group result, guest group rules, unchanged values, failures | `Test/Unit/Group/InlineEditTest.php` |
| Inline edit: endpoint (JSON result, partial failure, tax class, exclusions kept, guest group, form key, GET, shapes) | `Test/Integration/Grid/InlineEditControllerTest.php`, `Test/Integration/Grid/InlineEditClashTest.php` |
| Inline edit: editors hidden without the save permission | `Test/Unit/Plugin/GridInlineEditAccessTest.php`, `Test/Integration/Controller/Adminhtml/Index/*RoleTest.php` |
| Delete a single group from the grid: permission, form key, HTTP method, protected group | `Test/Integration/Grid/DeleteControllerTest.php` |

## Browser coverage (`Test/Playwright/`)

| Story | Spec |
|---|---|
| Manage | `customer-group-form.spec.ts`, `customer-group-grid-parity.spec.ts`, `customer-group-native.spec.ts` |
| Search | `customer-group-search.spec.ts` |
| Export | `customer-group-export.spec.ts`, `customer-group-export-columns.spec.ts` |
| Bulk delete and delete impact | `customer-group-bulk-delete.spec.ts`, `customer-group-delete-impact.spec.ts` |
| Customer count per group | `customer-group-customer-count.spec.ts` |
| Bounded bulk requests (500 groups, 5000 customers), Nth copy | `customer-group-bounded.spec.ts` |
| Excluded websites in the grid | `customer-group-excluded-websites.spec.ts` |
| Duplicate | `customer-group-duplicate.spec.ts` |
| Inline edit | `customer-group-inline-edit.spec.ts` |
| Bulk change tax class | `customer-group-bulk-tax-class.spec.ts` |
| Restrict permissions, form keys | `customer-group-permissions.spec.ts`, `customer-group-form-key.spec.ts` |
| Keyboard operation, WCAG A/AA (axe) | `customer-group-a11y.spec.ts`, `customer-group-a11y-states.spec.ts` (open inline editor, menus, filters, count link, read-only form; WCAG 2.2 tag), `customer-group-keyboard.spec.ts` (sub-menu, Duplicate, delete confirmations, count link, focus and live region after an inline save) |

Browser verification belongs in `Test/Playwright/` and must exercise the rendered controls, confirmations, navigation, bookmarks, downloads and persisted results. Run it only against a disposable environment with isolated fixtures.
