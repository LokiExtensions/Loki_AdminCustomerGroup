import {expect, test} from './helpers/fixture';
import {adminLogin, formKey, seedLimitedAdmin, sql, unkeyedUrl} from './helpers/admin';
import {
    anyMessage, bulkMenu, chooseBulkAction, dialogControl, openBulkMenu, openGrid, rowCheckbox, selectAllAcrossPages,
    selectRows, setPageSize, watchPosts,
} from './helpers/customer-group';
import {lokiGrid, lokiSearch, sqlRows, waitForLokiGrid} from './helpers/grid';

test.use({actionTimeout: 20_000});

const PARENT = 'Change Tax Class';

function confirmation(taxClassName: string): string {
    return `Set the tax class of the selected customer groups to "${taxClassName}"?`;
}

test.describe('Loki customer group bulk tax class', () => {
    test('offers one sub-action per tax class, asks for confirmation and reports each group', async ({page, groupData}) => {
        const [changing, already] = [groupData.groups[0], groupData.groups[1]];
        const target = groupData.taxClasses.find(taxClass => taxClass.id === already.taxClassId)!;
        expect(changing.taxClassId).not.toBe(target.id);
        const before = groupData.read();

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        await selectRows(page, [changing.id, already.id]);
        await openBulkMenu(page);
        await bulkMenu(page).getByRole('button', {name: PARENT}).click();
        for (const taxClass of groupData.taxClasses) {
            await expect(bulkMenu(page).getByRole('button', {name: taxClass.name})).toBeVisible();
        }
        await expect(bulkMenu(page).getByRole('button', {name: 'Retail Customer'})).toBeVisible();

        const posts = watchPosts(page, '/massTaxClass/');
        const dialogs = dialogControl(page);
        await bulkMenu(page).getByRole('button', {name: target.name}).click();
        await expect.poll(() => dialogs.messages).toEqual([confirmation(target.name)]);
        await page.waitForLoadState('networkidle');
        expect(posts).toEqual([]);
        expect(groupData.read()).toEqual(before);

        dialogs.accept = true;
        await chooseBulkAction(page, target.name, PARENT);
        await expect(anyMessage(page, `Customer group #${changing.id} now uses the tax class "${target.name}".`)).toBeVisible();
        await expect(anyMessage(page, `Already using the tax class "${target.name}" and left as they are: #${already.id}.`)).toBeVisible();
        await waitForLokiGrid(page);

        const after = groupData.read();
        expect(after.find(group => group.id === changing.id)?.taxClassId).toBe(target.id);
        expect(after.filter(group => ![changing.id, already.id].includes(group.id)))
            .toEqual(before.filter(group => ![changing.id, already.id].includes(group.id)));
    });

    test('reports a group that cannot be saved while the others are changed', async ({page, groupData}) => {
        const [changing, vanishing] = [groupData.groups[0], groupData.groups[2]];
        const target = groupData.taxClasses.find(taxClass => taxClass.id !== changing.taxClassId)!;

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        await selectRows(page, [changing.id, vanishing.id]);
        sql(`DELETE FROM customer_group WHERE customer_group_id = ${Number(vanishing.id)}`);

        const dialogs = dialogControl(page);
        dialogs.accept = true;
        await chooseBulkAction(page, target.name, PARENT);
        await expect(anyMessage(page, `Customer group #${changing.id} now uses the tax class "${target.name}".`)).toBeVisible();
        await expect(anyMessage(page, `Customer group #${vanishing.id}: The customer group does not exist.`)).toBeVisible();
        expect(groupData.read().find(group => group.id === changing.id)?.taxClassId).toBe(target.id);
    });

    test('applies to select all with an exclusion and lists a bounded number of groups', async ({page, groupData}) => {
        const excluded = groupData.groups[0];
        const target = {id: '3', name: 'Retail Customer'};
        const affected = groupData.groups.filter(group => group.id !== excluded.id);
        const changed = affected.filter(group => group.taxClassId !== target.id);
        expect(changed.length).toBeGreaterThan(20);

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        await setPageSize(page, 20);
        await selectAllAcrossPages(page);
        await rowCheckbox(page, excluded.id).uncheck();
        await expect(lokiGrid(page).getByText(`(${groupData.groups.length - 1} selected)`)).toBeVisible();

        const dialogs = dialogControl(page);
        dialogs.accept = true;
        await chooseBulkAction(page, target.name, PARENT);
        await expect(anyMessage(page, `${changed.length} customer groups now use the tax class "${target.name}": #`)).toBeVisible();
        await expect(anyMessage(page, `and ${changed.length - 20} more.`)).toBeVisible();
        await waitForLokiGrid(page);

        const after = new Map(sqlRows(`SELECT customer_group_id, tax_class_id FROM customer_group WHERE customer_group_code LIKE '%${groupData.marker}%'`)
            .map(([id, taxClassId]) => [id, taxClassId]));
        expect(after.size).toBe(groupData.groups.length);
        for (const group of groupData.groups) {
            expect(after.get(group.id), group.name).toBe(group.id === excluded.id ? group.taxClassId : target.id);
        }
    });

    test('is hidden without the save permission and refused when requested directly', async ({browser, groupData}) => {
        const [group] = groupData.groups;
        const admin = seedLimitedAdmin(['view', 'delete']);
        const context = await browser.newContext({ignoreHTTPSErrors: true, baseURL: process.env.TEST_URL});
        try {
            const page = await context.newPage();
            await adminLogin(page, admin, {dashboard: false});
            await openGrid(page);
            await lokiSearch(page, groupData.marker);
            await selectRows(page, [group.id]);
            await openBulkMenu(page);
            await expect(bulkMenu(page).getByRole('button', {name: 'Delete'})).toBeVisible();
            await expect(bulkMenu(page).getByRole('button', {name: PARENT})).toHaveCount(0);

            const target = groupData.taxClasses.find(taxClass => taxClass.id !== group.taxClassId)!;
            const response = await page.request.post(
                `${unkeyedUrl('loki_customer_group/index/massTaxClass')}`.replace(/\/key\//, `/tax_class_id/${target.id}/key/`),
                {form: {form_key: await formKey(page), 'selected[]': group.id}}
            );
            expect(response.status()).toBe(403);
            expect(groupData.read().find(row => row.id === group.id)?.taxClassId).toBe(group.taxClassId);
        } finally {
            await context.close();
            admin.cleanup();
        }
    });
});
