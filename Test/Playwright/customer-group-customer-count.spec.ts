import {Page} from '@playwright/test';
import {expect, test} from './helpers/fixture';
import {adminLogin, gotoMenuLink, seedLimitedAdmin} from './helpers/admin';
import {cell, excludeWebsites, openGrid, setFilters, setPageSize} from './helpers/customer-group';
import {coreGrid, lokiGrid, lokiRowIds, lokiSearch, lokiSort, lokiTotal, lokiUpdate, waitForCoreGrid} from './helpers/grid';

test.use({actionTimeout: 20_000});

async function filterCount(page: Page, from: string, to: string): Promise<void> {
    const grid = lokiGrid(page);
    if (await grid.getByRole('button', {name: 'Apply Filters', exact: true}).isHidden()) {
        await grid.getByRole('button', {name: /Filters/}).click();
    }
    await grid.getByLabel('From Customers').fill(from);
    await grid.getByLabel('To Customers').fill(to);
    await lokiUpdate(page, () => grid.getByRole('button', {name: 'Apply Filters', exact: true}).click());
}

test.describe('Loki customer group customer count', () => {
    test('shows, sorts and filters the number of customers', async ({page, groupData}) => {
        const [many, one, none] = groupData.groups;
        groupData.addCustomers(many.id, 3);
        groupData.addCustomers(one.id, 1);

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        await setPageSize(page, 50);

        await expect(cell(page, many.id, 'customers')).toHaveText('3');
        await expect(cell(page, one.id, 'customers')).toHaveText('1');
        await expect(cell(page, none.id, 'customers')).toHaveText('0');
        await expect(cell(page, many.id, 'customers').getByRole('link', {name: `Show 3 customers of group ${many.name}`})).toBeVisible();
        await expect(cell(page, none.id, 'customers').getByRole('link')).toHaveCount(0);

        await lokiSort(page, 'customer_count', 'DESC');
        expect((await lokiRowIds(page)).slice(0, 2)).toEqual([many.id, one.id]);
        await lokiSort(page, 'customer_count', 'ASC');
        expect((await lokiRowIds(page)).slice(-2)).toEqual([one.id, many.id]);

        await filterCount(page, '1', '5');
        await expect.poll(() => lokiTotal(page)).toBe(2);
        expect((await lokiRowIds(page)).sort()).toEqual([many.id, one.id].sort());
        await filterCount(page, '2', '');
        await expect.poll(() => lokiTotal(page)).toBe(1);
        expect(await lokiRowIds(page)).toEqual([many.id]);
    });

    test('filters on exactly zero customers', async ({page, groupData}) => {
        test.fail(true, 'Loki_AdminComponents Filter::isEmpty() uses empty(), so a range of 0 to 0 is dropped');
        const [many, one] = groupData.groups;
        groupData.addCustomers(many.id, 1);
        groupData.addCustomers(one.id, 1);

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        await filterCount(page, '0', '0');
        await expect.poll(() => lokiTotal(page)).toBe(groupData.groups.length - 2);
        expect(await lokiRowIds(page)).not.toContain(many.id);
    });

    test('keeps the count range when a later column filter is added', async ({page, groupData}) => {
        test.fail(true, 'Loki_AdminComponents flattens a range filter to a string when another filter changes (FINDINGS S1)');
        const [many, one] = groupData.groups;
        const website = groupData.websites[0];
        excludeWebsites([many.id, one.id], website.id);
        groupData.addCustomers(many.id, 3);
        groupData.addCustomers(one.id, 1);

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        await filterCount(page, '2', '');
        await expect.poll(() => lokiTotal(page)).toBe(1);
        await setFilters(page, {website: website.name});
        await expect.poll(() => lokiTotal(page)).toBe(1);
        expect(await lokiRowIds(page)).toEqual([many.id]);
    });

    test('links to the customer grid filtered on the group and keeps other filters', async ({page, groupData}) => {
        const [group, other] = groupData.groups;
        const mine = groupData.addCustomers(group.id, 3);
        const others = groupData.addCustomers(other.id, 2);

        await gotoMenuLink(page, 'customer/index/');
        await waitForCoreGrid(page, 'customer_listing');
        const search = page.locator('#fulltext').first();
        await search.fill(groupData.marker);
        const saved = page.waitForResponse(response => response.url().includes('/mui/bookmark/save')
            && decodeURIComponent(response.request().postData() ?? '').includes(`"search":{"value":"${groupData.marker}"}`));
        await search.press('Enter');
        await expect(page.locator('.admin__data-grid-outer-wrap').getByText(others[0]).first()).toBeVisible();
        await saved;

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        await cell(page, group.id, 'customers').getByRole('link').click();
        await expect(page).toHaveURL(/\/customer\/index\//);
        await waitForCoreGrid(page, 'customer_listing');

        const customerGrid = coreGrid(page, 'customer_listing');
        for (const email of mine) {
            await expect(customerGrid.getByText(email, {exact: true})).toBeVisible();
        }
        for (const email of others) {
            await expect(customerGrid.getByText(email, {exact: true})).toHaveCount(0);
        }
        await expect(page.getByText('The customer grid is filtered on this group. Your other active filters and search were kept.').first()).toBeVisible();
        await expect(search).toHaveValue(groupData.marker);
        await expect(customerGrid.getByText(group.name).first()).toBeVisible();
    });

    test('offers no link without the permission to manage customers', async ({browser, groupData}) => {
        const [group, empty] = groupData.groups;
        groupData.addCustomers(group.id, 2);
        const admin = seedLimitedAdmin(['view']);
        const context = await browser.newContext({ignoreHTTPSErrors: true, baseURL: process.env.TEST_URL});
        try {
            const page = await context.newPage();
            await adminLogin(page, admin, {dashboard: false});
            await openGrid(page);
            await lokiSearch(page, groupData.marker);
            await expect(cell(page, group.id, 'customers')).toHaveText('2');
            await expect(cell(page, empty.id, 'customers')).toHaveText('0');
            await expect(lokiGrid(page).locator('td a[href*="/loki_customer_group/index/customers/"]')).toHaveCount(0);
        } finally {
            await context.close();
            admin.cleanup();
        }
    });
});
