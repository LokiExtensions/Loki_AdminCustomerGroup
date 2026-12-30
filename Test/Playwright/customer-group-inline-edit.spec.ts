import {expect, test} from './helpers/fixture';
import {adminLogin, formKey, seedLimitedAdmin, unkeyedUrl} from './helpers/admin';
import {cell, dialogControl, excludeWebsites, groupRow, inlineEditor, openGrid} from './helpers/customer-group';
import {lokiGrid, lokiSearch, lokiTotal, waitForLokiGrid} from './helpers/grid';

test.use({actionTimeout: 20_000});

test.describe('Loki customer group inline edit', () => {
    test('edits the name with the keyboard and keeps the excluded websites', async ({page, groupData}) => {
        const [group] = groupData.groups;
        const website = groupData.websites[0];
        excludeWebsites([group.id], website.id);
        const renamed = `${groupData.marker}-renamed`;

        await openGrid(page);
        await lokiSearch(page, group.name);
        const dialogs = dialogControl(page);
        const editor = inlineEditor(page, group.id, 'name');
        await editor.trigger.focus();
        await editor.trigger.press('Enter');
        await expect(editor.field).toBeFocused();
        await expect(editor.field).toHaveValue(group.name);
        await editor.field.fill(renamed);
        await editor.save.focus();
        await editor.save.press('Enter');
        await expect.poll(() => lokiTotal(page)).toBe(0);
        await lokiSearch(page, renamed);
        await expect(cell(page, group.id, 'name')).toContainText(renamed);
        await waitForLokiGrid(page);
        expect(groupData.read().find(row => row.id === group.id)).toMatchObject({name: renamed, taxClassId: group.taxClassId});
        expect(groupData.readExclusions()).toEqual([{groupId: group.id, websiteId: website.id}]);

        expect(dialogs.messages).toEqual([]);
        await page.reload();
        await waitForLokiGrid(page);
        await expect(cell(page, group.id, 'name')).toContainText(renamed);
        await expect(editor.trigger).toBeVisible();
    });

    test('edits the tax class after a double click and Escape cancels an edit', async ({page, groupData}) => {
        const [group] = groupData.groups;
        const target = groupData.taxClasses.find(taxClass => taxClass.id !== group.taxClassId)!;

        await openGrid(page);
        await lokiSearch(page, group.name);
        const editor = inlineEditor(page, group.id, 'tax');
        await editor.cell.locator('label').dblclick();
        await expect(editor.field).toBeVisible();
        await editor.field.selectOption(target.id);
        await editor.field.press('Escape');
        await expect(editor.field).toBeHidden();
        await expect(editor.trigger).toBeFocused();
        expect(groupData.read().find(row => row.id === group.id)?.taxClassId).toBe(group.taxClassId);

        await editor.cell.locator('label').dblclick();
        await editor.field.selectOption(target.id);
        await editor.save.click();
        await expect(cell(page, group.id, 'tax')).toContainText(target.name);
        expect(groupData.read().find(row => row.id === group.id)?.taxClassId).toBe(target.id);
    });

    test('shows the error of an invalid name and changes nothing', async ({page, groupData}) => {
        const [group, other] = groupData.groups;
        const before = groupData.read();

        await openGrid(page);
        await lokiSearch(page, group.name);
        const dialogs = dialogControl(page);
        dialogs.accept = true;
        const editor = inlineEditor(page, group.id, 'name');

        for (const value of [other.name, '', ' '.repeat(3), 'x'.repeat(33)]) {
            const seen = dialogs.messages.length;
            await editor.trigger.click();
            await editor.field.fill(value);
            await editor.save.click();
            await expect.poll(() => dialogs.messages.length).toBe(seen + 1);
            expect(dialogs.messages.at(-1)).toContain(`[ID: ${group.id}]`);
            await expect(editor.field).toBeVisible();
            await editor.cancel.click();
        }
        expect(dialogs.messages[0]).toBe(`[ID: ${group.id}] Customer Group already exists.`);
        expect(groupData.read()).toEqual(before);
    });

    test('the guest group name is immutable and its tax class can be changed', async ({page, groupData}) => {
        const target = groupData.taxClasses[0];

        await openGrid(page);
        await lokiSearch(page, 'NOT LOGGED IN');
        const dialogs = dialogControl(page);
        dialogs.accept = true;
        const name = inlineEditor(page, '0', 'name');
        await name.trigger.click();
        await name.field.fill('Somebody');
        await name.save.click();
        await expect.poll(() => dialogs.messages).toEqual(['[ID: 0] The name of the NOT LOGGED IN group cannot be changed.']);
        await name.cancel.click();
        await expect(cell(page, '0', 'name')).toContainText('NOT LOGGED IN');

        const tax = inlineEditor(page, '0', 'tax');
        await tax.trigger.click();
        await tax.field.selectOption(target.id);
        await tax.save.click();
        await expect(cell(page, '0', 'tax')).toContainText(target.name);
        await waitForLokiGrid(page);
        expect(dialogs.messages).toHaveLength(1);
    });

    test('a view-only role sees read-only cells and cannot post an inline edit', async ({browser, groupData}) => {
        const [group] = groupData.groups;
        const admin = seedLimitedAdmin(['view']);
        const context = await browser.newContext({ignoreHTTPSErrors: true, baseURL: process.env.TEST_URL});
        try {
            const page = await context.newPage();
            await adminLogin(page, admin, {dashboard: false});
            await openGrid(page);
            await lokiSearch(page, group.name);
            await expect(groupRow(page, group.id)).toBeVisible();
            await expect(lokiGrid(page).getByRole('button', {name: /^Edit /})).toHaveCount(0);
            await groupRow(page, group.id).getByText(group.name).dblclick();
            await expect(lokiGrid(page).locator('input[id^="loki-inline-edit-"]')).toHaveCount(0);

            const response = await page.request.post(unkeyedUrl('loki_customer_group/index/inlineEdit'), {
                form: {form_key: await formKey(page), isAjax: 'true', [`items[${group.id}][customer_group_code]`]: 'hijacked'},
            });
            expect(response.status()).toBe(403);
            expect(groupData.read().find(row => row.id === group.id)?.name).toBe(group.name);
        } finally {
            await context.close();
            admin.cleanup();
        }
    });
});
