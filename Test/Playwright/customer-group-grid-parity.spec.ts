import {expect, test} from '@playwright/test';
import {adminLogin, gotoMenuLink} from './helpers/admin';
import {coreRowIds, coreTotal, lokiGrid, lokiRowIds, lokiSort, lokiTotal, resetBookmarks, waitForLokiGrid} from './helpers/grid';

const NAMESPACE = 'customer_group_listing';
const LOKI_MENU = 'loki_customer_group/index/index/';
const CORE_MENU = 'customer/group/';

test.describe.configure({mode: 'serial'});

test.describe('Loki customer groups grid has parity with the core customer_group_listing', () => {
    test.beforeEach(async ({page}) => {
        resetBookmarks(NAMESPACE);
        await adminLogin(page);
        await gotoMenuLink(page, LOKI_MENU);
        await waitForLokiGrid(page);
    });

    test.afterEach(() => resetBookmarks(NAMESPACE));

    test('the default view shows the same rows as the core grid', async ({page}) => {
        const lokiIds = await lokiRowIds(page);
        const total = await lokiTotal(page);
        expect(lokiIds).toContain('1');
        await expect(lokiGrid(page)).toContainText('General');
        await expect(lokiGrid(page)).toContainText('Retail Customer');

        await gotoMenuLink(page, CORE_MENU);
        expect(await coreRowIds(page, NAMESPACE, false)).toEqual(lokiIds);
        expect(await coreTotal(page, NAMESPACE)).toBe(total);
    });

    test('sorting by group name is shared with the core grid', async ({page}) => {
        await lokiSort(page, 'customer_group_code', 'DESC');
        const lokiIds = await lokiRowIds(page);

        await gotoMenuLink(page, CORE_MENU);
        expect(await coreRowIds(page, NAMESPACE, false)).toEqual(lokiIds);
    });

    test('the "Add New Customer Group" button and the edit action open the core pages', async ({page}) => {
        await expect(lokiGrid(page).getByRole('button', {name: 'Add New Customer Group'})).toBeVisible();
        const editLink = lokiGrid(page).locator('tr[data-item-id="1"] [data-action="edit"] a');
        expect(await editLink.getAttribute('href')).toContain('/customer/group/edit/id/1/');
        await lokiGrid(page).getByRole('button', {name: 'Add New Customer Group'}).click();
        await expect(page).toHaveURL(/\/customer\/group\/new\//);
    });
});
