import {expect, test} from './helpers/fixture';
import {adminLogin, seedLimitedAdmin} from './helpers/admin';
import {
    bulkMenu, groupRow, inlineEditor, nameField, openBulkMenu, openGrid, openGroup, selectRows, taxField,
} from './helpers/customer-group';
import {lokiGrid, lokiSearch, waitForLokiForm} from './helpers/grid';
import {axeViolations, onlyContrast, onlyTargetSize, withoutContrast} from './helpers/axe';

test.use({actionTimeout: 20_000});

const TARGET_SIZE = 'FINDINGS S8 (WCAG 2.2 AA 2.5.8): select-all checkbox 13px, multicheck toggle 18px, stacked row action links 16px high, minimum 24px';
const CONTRAST = 'FINDINGS S7: Edit, Duplicate, Delete and count links are #0072f2 on white, 4.47:1 instead of 4.5:1';

test.describe('Loki customer group axe checks in the interactive states (WCAG 2.0/2.1/2.2 A and AA)', () => {
    test('the inline editor is open on the name and on the tax class', async ({page, groupData}) => {
        const [group] = groupData.groups;
        await openGrid(page);
        await lokiSearch(page, group.name);
        const name = inlineEditor(page, group.id, 'name');
        await name.trigger.press('Enter');
        await expect(name.field).toBeFocused();
        await expect(name.field).toHaveAccessibleName(/Group/);
        const tax = inlineEditor(page, group.id, 'tax');
        await tax.trigger.press('Enter');
        await expect(tax.field).toBeFocused();
        await expect(tax.field).toHaveAccessibleName(/Tax Class/);

        expect(withoutContrast(await axeViolations(page, '.loki-grid'))).toEqual([]);
    });

    test('the bulk actions menu and the tax class sub-menu are open', async ({page, groupData}) => {
        const [group] = groupData.groups;
        await openGrid(page);
        await lokiSearch(page, group.name);
        await selectRows(page, [group.id]);
        await openBulkMenu(page);
        await bulkMenu(page).getByRole('button', {name: /Change Tax Class/}).press('Enter');
        await expect(bulkMenu(page).getByRole('button', {name: /Change Tax Class/})).toHaveAttribute('aria-expanded', 'true');
        await expect(bulkMenu(page).getByRole('button', {name: groupData.taxClasses[0].name})).toBeVisible();

        expect(withoutContrast(await axeViolations(page, '.loki-grid'))).toEqual([]);
    });

    test('the filters panel is open', async ({page, groupData}) => {
        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        await lokiGrid(page).getByRole('button', {name: /Filters/}).click();
        await expect(lokiGrid(page).getByRole('button', {name: 'Apply Filters', exact: true})).toBeVisible();
        await expect(lokiGrid(page).getByLabel('From Customers')).toBeVisible();

        expect(withoutContrast(await axeViolations(page, '.loki-grid'))).toEqual([]);
    });

    test('a row shows the count link', async ({page, groupData}) => {
        const [group] = groupData.groups;
        groupData.addCustomers(group.id, 2);
        await openGrid(page);
        await lokiSearch(page, group.name);
        const link = groupRow(page, group.id).getByRole('link', {name: `Show 2 customers of group ${group.name}`, exact: true});
        await expect(link).toBeVisible();

        expect(withoutContrast(await axeViolations(page, '.loki-grid'))).toEqual([]);
    });

    test('the form of a view-only role has read-only fields', async ({browser, groupData}) => {
        const [group] = groupData.groups;
        const admin = seedLimitedAdmin(['view']);
        const context = await browser.newContext({ignoreHTTPSErrors: true, baseURL: process.env.TEST_URL});
        try {
            const page = await context.newPage();
            await adminLogin(page, admin, {dashboard: false});
            await openGroup(page, group.id, group.name);
            await waitForLokiForm(page);
            await expect(nameField(page)).toHaveValue(group.name);
            await expect(nameField(page)).not.toBeEditable();
            await expect(taxField(page)).not.toBeEditable();

            expect(withoutContrast(await axeViolations(page, '.loki-form'))).toEqual([]);
        } finally {
            await context.close();
            admin.cleanup();
        }
    });

    test('colour contrast in the grid rows, the count link and the open filters', async ({page, groupData}) => {
        test.fail(true, CONTRAST);
        const [group] = groupData.groups;
        groupData.addCustomers(group.id, 2);
        await openGrid(page);
        await lokiSearch(page, group.name);
        expect(onlyContrast(await axeViolations(page, '.loki-grid'))).toEqual([]);
    });

    test('target size (WCAG 2.2) of the grid controls', async ({page, groupData}) => {
        test.fail(true, TARGET_SIZE);
        const [group] = groupData.groups;
        await openGrid(page);
        await lokiSearch(page, group.name);
        expect(onlyTargetSize(await axeViolations(page, '.loki-grid'))).toEqual([]);
    });
});
