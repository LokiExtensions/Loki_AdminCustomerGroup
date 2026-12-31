import {APIResponse, Page} from '@playwright/test';
import {expect, test} from './helpers/fixture';
import {adminLogin, formKey, keyedUrl, LimitedPermission, seedLimitedAdmin, unkeyedUrl} from './helpers/admin';
import {
    bulkMenu, exclusionsField, groupRow, nameField, openBulkMenu, openGrid, openGroup, selectRows, taxField
} from './helpers/customer-group';
import {lokiGrid, lokiSearch} from './helpers/grid';

test.use({actionTimeout: 20_000});

const DENIED = 'Sorry, you need permissions to view this content.';

type Endpoint = {name: string; path: string; params: (id: string) => Record<string, string>};

const ENDPOINTS: Record<string, Endpoint> = {
    massDelete: {name: 'massDelete', path: 'loki_customer_group/index/massDelete', params: id => ({'selected[]': id})},
    massTaxClass: {name: 'massTaxClass', path: 'loki_customer_group/index/massTaxClass/tax_class_id/3', params: id => ({'selected[]': id})},
    inlineEdit: {
        name: 'inlineEdit', path: 'loki_customer_group/index/inlineEdit',
        params: id => ({isAjax: 'true', [`items[${id}][customer_group_code]`]: 'hijacked'}),
    },
    duplicate: {name: 'duplicate', path: 'loki_customer_group/index/duplicate', params: id => ({id})},
    delete: {name: 'delete', path: 'loki_customer_group/index/delete', params: id => ({id})},
    export: {name: 'export', path: 'loki_customer_group/index/export', params: () => ({})},
};

async function post(page: Page, endpoint: Endpoint, id: string): Promise<APIResponse> {
    return page.request.post(unkeyedUrl(endpoint.path), {
        form: {form_key: await formKey(page), ...endpoint.params(id)},
        maxRedirects: 0,
    });
}

async function postWithoutEffect(page: Page, endpoint: Endpoint, id: string): Promise<APIResponse> {
    return page.request.post(unkeyedUrl(endpoint.path), {
        form: {form_key: 'invalidformkey00', ...endpoint.params(id)},
        maxRedirects: 0,
    });
}

async function get(page: Page, path: string): Promise<APIResponse> {
    return page.request.get(await keyedUrl(page, path), {maxRedirects: 0});
}

async function expectDenied(response: APIResponse): Promise<void> {
    expect(response.status()).toBe(403);
    expect(await response.text()).toContain(DENIED);
}

async function withAdmin(
    browser: import('@playwright/test').Browser,
    permissions: LimitedPermission[],
    callback: (page: Page) => Promise<void>,
    withComponents = true
): Promise<void> {
    const admin = seedLimitedAdmin(permissions, withComponents);
    const context = await browser.newContext({ignoreHTTPSErrors: true, baseURL: process.env.TEST_URL});
    try {
        const page = await context.newPage();
        await adminLogin(page, admin, {dashboard: false});
        await callback(page);
    } finally {
        await context.close();
        admin.cleanup();
    }
}

async function bulkActionLabels(page: Page): Promise<string[]> {
    if (await lokiGrid(page).getByRole('button', {name: 'Bulk actions', exact: true}).count() === 0) {
        return [];
    }
    await openBulkMenu(page);
    return (await bulkMenu(page).locator('> li > button').allInnerTexts()).map(text => text.trim());
}

test.describe('Loki customer group permissions in the browser', () => {
    test('view only: read controls only, create and every write endpoint denied', async ({browser, groupData}) => {
        const [group] = groupData.groups;
        const before = groupData.read();
        await withAdmin(browser, ['view'], async page => {
            await openGrid(page);
            await lokiSearch(page, group.name);
            await expect(lokiGrid(page).getByRole('button', {name: 'Add New Customer Group'})).toHaveCount(0);
            await expect(groupRow(page, group.id).getByRole('link', {name: 'Edit', exact: true})).toBeVisible();
            await expect(groupRow(page, group.id).getByRole('link', {name: 'Duplicate'})).toHaveCount(0);
            await expect(groupRow(page, group.id).getByRole('link', {name: 'Delete'})).toHaveCount(0);
            await selectRows(page, [group.id]);
            expect(await bulkActionLabels(page)).toEqual([]);

            await openGroup(page, group.id, group.name);
            for (const button of ['Save Customer Group', 'Delete', 'Duplicate']) {
                await expect(page.getByRole('button', {name: button, exact: true})).toHaveCount(0);
            }
            await expect(page.getByRole('button', {name: 'Back', exact: true})).toBeVisible();
            for (const field of [nameField(page), taxField(page), exclusionsField(page)]) {
                await expect(field).toBeDisabled();
            }

            await expectDenied(await get(page, 'loki_customer_group/index/edit'));
            expect((await get(page, `loki_customer_group/index/edit/id/${group.id}`)).status()).toBe(200);
            for (const name of ['massDelete', 'massTaxClass', 'inlineEdit', 'duplicate', 'delete']) {
                await expectDenied(await post(page, ENDPOINTS[name], group.id));
            }
            expect((await postWithoutEffect(page, ENDPOINTS.export, group.id)).status()).toBe(302);
            await expectDenied(await get(page, `loki_customer_group/index/customers/id/${group.id}`));
        });
        expect(groupData.read()).toEqual(before);
    });

    test('view and save: create, duplicate and bulk tax class but no deletion', async ({browser, groupData}) => {
        const [group] = groupData.groups;
        const before = groupData.read();
        await withAdmin(browser, ['view', 'save'], async page => {
            await openGrid(page);
            await lokiSearch(page, group.name);
            await expect(lokiGrid(page).getByRole('button', {name: 'Add New Customer Group'})).toBeVisible();
            await expect(groupRow(page, group.id).getByRole('link', {name: 'Duplicate'})).toBeVisible();
            await expect(groupRow(page, group.id).getByRole('link', {name: 'Delete'})).toHaveCount(0);
            await selectRows(page, [group.id]);
            expect(await bulkActionLabels(page)).toEqual([expect.stringContaining('Change Tax Class')]);

            await openGroup(page, group.id, group.name);
            await expect(page.getByRole('button', {name: 'Save Customer Group', exact: true})).toBeVisible();
            await expect(page.getByRole('button', {name: 'Duplicate', exact: true})).toBeVisible();
            await expect(page.getByRole('button', {name: 'Delete', exact: true})).toHaveCount(0);

            expect((await get(page, 'loki_customer_group/index/edit')).status()).toBe(200);
            for (const name of ['massDelete', 'delete']) {
                await expectDenied(await post(page, ENDPOINTS[name], group.id));
            }
            for (const name of ['massTaxClass', 'inlineEdit', 'duplicate']) {
                expect((await postWithoutEffect(page, ENDPOINTS[name], group.id)).status(), name).toBe(302);
            }
        });
        expect(groupData.read()).toEqual(before);
    });

    test('view and delete: deletion controls but no create, save, duplicate or bulk tax class', async ({browser, groupData}) => {
        const [group] = groupData.groups;
        const before = groupData.read();
        await withAdmin(browser, ['view', 'delete'], async page => {
            await openGrid(page);
            await lokiSearch(page, group.name);
            await expect(lokiGrid(page).getByRole('button', {name: 'Add New Customer Group'})).toHaveCount(0);
            await expect(groupRow(page, group.id).getByRole('link', {name: 'Delete'})).toBeVisible();
            await expect(groupRow(page, group.id).getByRole('link', {name: 'Duplicate'})).toHaveCount(0);
            await selectRows(page, [group.id]);
            expect(await bulkActionLabels(page)).toEqual(['Delete']);

            await openGroup(page, group.id, group.name);
            await expect(page.getByRole('button', {name: 'Delete', exact: true})).toBeVisible();
            for (const button of ['Save Customer Group', 'Duplicate']) {
                await expect(page.getByRole('button', {name: button, exact: true})).toHaveCount(0);
            }

            await expectDenied(await get(page, 'loki_customer_group/index/edit'));
            for (const name of ['massTaxClass', 'inlineEdit', 'duplicate']) {
                await expectDenied(await post(page, ENDPOINTS[name], group.id));
            }
            for (const name of ['massDelete', 'delete']) {
                expect((await postWithoutEffect(page, ENDPOINTS[name], group.id)).status(), name).toBe(302);
            }
        });
        expect(groupData.read()).toEqual(before);
    });

    test('save and delete without view: every Loki page and endpoint is denied', async ({browser, groupData}) => {
        const [group] = groupData.groups;
        const before = groupData.read();
        await withAdmin(browser, ['save', 'delete'], async page => {
            await expect(page.locator('a[href*="/loki_customer_group/index/index/"]')).toHaveCount(0);
            for (const path of [
                'loki_customer_group/index/index',
                'loki_customer_group/index/edit',
                `loki_customer_group/index/edit/id/${group.id}`,
            ]) {
                await expectDenied(await get(page, path));
            }
            for (const endpoint of Object.values(ENDPOINTS)) {
                await expectDenied(await post(page, endpoint, group.id));
            }
        });
        expect(groupData.read()).toEqual(before);
    });

    test('without the Loki Components resource the grid renders but cannot refresh', async ({browser, groupData}) => {
        test.info().annotations.push({type: 'known-limitation', description: 'FINDINGS S3: roles need Loki_Components::index'});
        const [group] = groupData.groups;
        await withAdmin(browser, ['view'], async page => {
            await openGrid(page);
            const refresh = page.waitForResponse(response => response.url().includes('/loki_components/index/html/'));
            await lokiGrid(page).getByRole('textbox', {name: 'Search by keyword', exact: true}).fill(group.name);
            await lokiGrid(page).getByRole('textbox', {name: 'Search by keyword', exact: true}).press('Enter');
            expect((await refresh).status()).toBe(403);
        }, false);
    });
});
