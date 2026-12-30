import {expect, test} from './helpers/fixture';
import {gotoMenuLink} from './helpers/admin';
import {coreRowIds, coreTotal, lokiGrid, lokiRowIds, lokiSort, lokiTotal, waitForLokiGrid} from './helpers/grid';

const NAMESPACE = 'customer_group_listing';
const LOKI_MENU = 'loki_customer_group/index/index/';
const CORE_MENU = 'customer/group/';

test.describe.configure({mode: 'serial'});

test.describe('Loki customer groups grid has parity with the core customer_group_listing', () => {
    test.beforeEach(async ({page}) => {
        await gotoMenuLink(page, LOKI_MENU);
        await waitForLokiGrid(page);
    });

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
        try {
            await lokiSort(page, 'customer_group_code', 'DESC');
            const lokiIds = await lokiRowIds(page);

            await gotoMenuLink(page, CORE_MENU);
            expect(await coreRowIds(page, NAMESPACE, false)).toEqual(lokiIds);
        } finally {
            await gotoMenuLink(page, LOKI_MENU);
            await waitForLokiGrid(page);
            await lokiSort(page, 'customer_group_id', 'ASC');
        }
    });

    test('the create button and edit action open the Loki form', async ({page}) => {
        await expect(lokiGrid(page).getByRole('button', {name: 'Add New Customer Group'})).toBeVisible();
        const editLink = lokiGrid(page).locator('tr[data-item-id="1"] [data-action="edit"] a');
        expect(await editLink.getAttribute('href')).toContain('/loki_customer_group/index/edit/id/1/');
        await lokiGrid(page).getByRole('button', {name: 'Add New Customer Group'}).click();
        await expect(page).toHaveURL(/\/loki_customer_group\/index\/edit\//);
        await expect(page.getByRole('textbox', {name: /Group Name/})).toBeVisible();
    });
});
