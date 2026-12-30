import {expect, test} from './helpers/fixture';
import {gotoMenuLink} from './helpers/admin';
import {openGrid} from './helpers/customer-group';
import {coreGrid, lokiGrid, lokiSearch, showAllCoreRows, waitForCoreGrid} from './helpers/grid';

test.use({actionTimeout: 20_000});

test.describe('Native Magento customer group screens next to the Loki grid', () => {
    test('create, edit and delete through the native screens show up in the Loki grid', async ({page, groupData}) => {
        const name = `${groupData.marker}-native-new`;
        const renamed = `${groupData.marker}-native-ren`;
        const taxClass = groupData.taxClasses[0];

        await gotoMenuLink(page, 'customer/group/');
        await waitForCoreGrid(page, 'customer_group_listing');
        await page.getByRole('button', {name: 'Add New Customer Group', exact: true}).click();
        await expect(page).toHaveURL(/\/customer\/group\/new\//);
        await expect(page.locator('.loki-form')).toHaveCount(0);
        await page.waitForLoadState('networkidle');
        await page.locator('input[name="code"]').fill(name);
        await page.locator('select[name="tax_class"]').selectOption(taxClass.id);
        await page.getByRole('button', {name: 'Save Customer Group'}).click();
        await expect(page).toHaveURL(/\/customer\/group\/(index\/)?key\//, {timeout: 60_000});
        await expect(page.getByText('You saved the customer group.')).toBeVisible();

        const created = groupData.findGroups(name);
        expect(created).toHaveLength(1);
        expect(created[0].taxClassId).toBe(taxClass.id);

        await openGrid(page);
        await lokiSearch(page, name);
        await expect(lokiGrid(page).locator(`tr[data-item-id="${created[0].id}"]`)).toContainText(name);

        await gotoMenuLink(page, 'customer/group/');
        await waitForCoreGrid(page, 'customer_group_listing');
        await showAllCoreRows(page, 'customer_group_listing');
        const row = coreGrid(page, 'customer_group_listing').locator('tbody tr.data-row')
            .filter({has: page.getByText(name, {exact: true})});
        await row.getByRole('button', {name: 'Select'}).click();
        await row.getByRole('link', {name: 'Edit'}).click();
        await expect(page).toHaveURL(new RegExp(`/customer/group/edit/id/${created[0].id}/`));
        await expect(page.locator('.loki-form')).toHaveCount(0);
        await page.waitForLoadState('networkidle');
        await expect(page.locator('input[name="code"]')).toHaveValue(name);
        await page.locator('input[name="code"]').fill(renamed);
        await page.getByRole('button', {name: 'Save Customer Group'}).click();
        await expect(page.getByText('You saved the customer group.')).toBeVisible({timeout: 60_000});
        expect(groupData.findGroups(renamed)).toHaveLength(1);

        await openGrid(page);
        await lokiSearch(page, renamed);
        await expect(lokiGrid(page).locator(`tr[data-item-id="${created[0].id}"]`)).toContainText(renamed);

        await gotoMenuLink(page, 'customer/group/');
        await waitForCoreGrid(page, 'customer_group_listing');
        await showAllCoreRows(page, 'customer_group_listing');
        const renamedRow = coreGrid(page, 'customer_group_listing').locator('tbody tr.data-row')
            .filter({has: page.getByText(renamed, {exact: true})});
        await renamedRow.getByRole('button', {name: 'Select'}).click();
        await renamedRow.getByRole('link', {name: 'Edit'}).click();
        await page.waitForLoadState('networkidle');
        await page.getByRole('button', {name: 'Delete Customer Group'}).click();
        await page.locator('.modal-popup._show .action-accept').click();
        await expect(page.getByText('You deleted the customer group.')).toBeVisible({timeout: 60_000});
        expect(groupData.findGroups(renamed)).toEqual([]);

        await openGrid(page);
        await lokiSearch(page, renamed);
        await expect(lokiGrid(page).locator(`tr[data-item-id="${created[0].id}"]`)).toHaveCount(0);
    });
});
