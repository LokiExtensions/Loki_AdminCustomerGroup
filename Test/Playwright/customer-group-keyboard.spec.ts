import {Locator, Page} from '@playwright/test';
import {expect, test} from './helpers/fixture';
import {
    anyMessage, bulkMenu, dialogControl, groupRow, inlineEditor, nameField, openBulkMenu, openGrid, openGroup, rowCheckbox,
    watchPosts,
} from './helpers/customer-group';
import {lokiGrid, lokiSearch, waitForLokiGrid} from './helpers/grid';

test.use({actionTimeout: 20_000});

async function focusInfo(page: Page): Promise<{tag: string; text: string; inGrid: boolean; inForm: boolean}> {
    return page.evaluate(() => {
        const element = document.activeElement as HTMLElement | null;
        return {
            tag: element?.tagName.toLowerCase() ?? '',
            text: (element?.getAttribute('aria-label') || element?.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 60),
            inGrid: !!element?.closest('.loki-grid'),
            inForm: !!element?.closest('.loki-form'),
        };
    });
}

async function reachByTab(page: Page, target: Locator, limit = 60): Promise<void> {
    for (let step = 0; step < limit; step++) {
        if (await target.evaluate(element => element === document.activeElement)) {
            return;
        }
        await page.keyboard.press('Tab');
    }
    throw new Error('The control was not reached with Tab in ' + limit + ' steps');
}

test.describe('Loki customer group keyboard-only operation', () => {
    test('the tax class sub-menu opens, is entered with Tab and closes with Escape returning focus', async ({page, groupData}) => {
        const [group] = groupData.groups;
        const target = groupData.taxClasses.find(taxClass => taxClass.id !== group.taxClassId)!;
        await openGrid(page);
        await lokiSearch(page, group.name);
        await rowCheckbox(page, group.id).press('Space');
        const bulk = lokiGrid(page).getByRole('button', {name: 'Bulk actions', exact: true});
        await bulk.focus();
        await bulk.press('Enter');
        const parent = bulkMenu(page).getByRole('button', {name: /Change Tax Class/});
        await expect(parent).toHaveAttribute('aria-expanded', 'false');
        await parent.focus();
        await parent.press('Enter');
        await expect(parent).toHaveAttribute('aria-expanded', 'true');

        const item = bulkMenu(page).getByRole('button', {name: target.name, exact: true});
        await page.keyboard.press('Tab');
        await expect(bulkMenu(page).locator('.action-submenu button').first()).toBeFocused();
        await reachByTab(page, item, 6);
        await page.keyboard.press('Escape');
        await expect(parent).toHaveAttribute('aria-expanded', 'false');
        await expect(parent).toBeFocused();

        const posts = watchPosts(page, '/massTaxClass/');
        const dialogs = dialogControl(page);
        await parent.press('Enter');
        await reachByTab(page, item, 6);
        await item.press('Enter');
        await expect.poll(() => dialogs.messages).toEqual([`Set the tax class of the selected customer groups to "${target.name}"?`]);
        await page.waitForLoadState('networkidle');
        expect(posts).toEqual([]);
        expect(groupData.read().find(row => row.id === group.id)?.taxClassId).toBe(group.taxClassId);
        const afterCancel = await focusInfo(page);
        test.info().annotations.push({type: 'focus-after-cancelled-bulk-confirm', description: JSON.stringify(afterCancel)});
        expect(afterCancel.inGrid, JSON.stringify(afterCancel)).toBe(true);

        dialogs.accept = true;
        await openBulkMenu(page);
        if (await parent.getAttribute('aria-expanded') !== 'true') {
            await parent.press('Enter');
        }
        await item.press('Enter');
        await expect(anyMessage(page, `Customer group #${group.id} now uses the tax class "${target.name}".`)).toBeVisible();
        expect(groupData.read().find(row => row.id === group.id)?.taxClassId).toBe(target.id);
    });

    test('the Duplicate row action is activated with Enter', async ({page, groupData}) => {
        const [group] = groupData.groups;
        await openGrid(page);
        await lokiSearch(page, group.name);
        const duplicate = groupRow(page, group.id).getByRole('link', {name: 'Duplicate', exact: true});
        await duplicate.focus();
        await duplicate.press('Space');
        await page.waitForLoadState('networkidle');
        const afterSpace = groupData.findGroups('Copy of ').filter(copy => copy.name.includes(group.name.slice(0, 16))).length;
        test.info().annotations.push({type: 'duplicate-link-space', description: `copies after Space: ${afterSpace} (a link is activated by Enter only)`});
        expect(afterSpace).toBe(0);

        await lokiSearch(page, group.name);
        await duplicate.focus();
        await duplicate.press('Enter');
        await expect(anyMessage(page, /^Customer group "Copy of .*" \(ID \d+\)/)).toBeVisible();
        expect(groupData.findGroups('Copy of ').filter(copy => copy.name.includes(group.name.slice(0, 16)))).toHaveLength(1);
    });

    test('the Duplicate button of the form is reached with Tab and activated with Enter', async ({page, groupData}) => {
        const [group] = groupData.groups;
        await openGroup(page, group.id, group.name);
        const duplicate = page.getByRole('button', {name: 'Duplicate', exact: true});
        await nameField(page).focus();
        await reachByTab(page, duplicate);
        await duplicate.press('Enter');
        await expect(page).toHaveURL(/\/loki_customer_group\/index\/edit\/id\/\d+\//);
        await expect(nameField(page)).toHaveValue(/^Copy of /);
        expect(page.url()).not.toContain(`/id/${group.id}/`);
        expect(groupData.findGroups('Copy of ').filter(copy => copy.name.includes(group.name.slice(0, 16)))).toHaveLength(1);
    });

    test('cancelling the delete confirmation of the form returns focus to the Delete button', async ({page, groupData}) => {
        const [group] = groupData.groups;
        await openGroup(page, group.id, group.name);
        const dialogs = dialogControl(page);
        const remove = page.getByRole('button', {name: 'Delete', exact: true});
        await nameField(page).focus();
        await reachByTab(page, remove);
        await remove.press('Enter');
        await expect.poll(() => dialogs.messages.length).toBe(1);
        expect(dialogs.messages[0]).toContain(`Delete customer group "${group.name}" (ID ${group.id})?`);
        await expect(remove).toBeFocused();
        expect(groupData.read().map(row => row.id)).toContain(group.id);

        dialogs.accept = true;
        await remove.press('Enter');
        await expect(page).toHaveURL(/\/loki_customer_group\/index\/index\//);
        await waitForLokiGrid(page);
        expect(groupData.read().map(row => row.id)).not.toContain(group.id);
    });

    test('cancelling the bulk delete confirmation keeps focus in the grid', async ({page, groupData}) => {
        const [group] = groupData.groups;
        await openGrid(page);
        await lokiSearch(page, group.name);
        await rowCheckbox(page, group.id).press('Space');
        const bulk = lokiGrid(page).getByRole('button', {name: 'Bulk actions', exact: true});
        await bulk.focus();
        await bulk.press('Enter');
        const posts = watchPosts(page, '/massDelete/');
        const dialogs = dialogControl(page);
        const remove = bulkMenu(page).getByRole('button', {name: 'Delete', exact: true});
        await remove.focus();
        await remove.press('Enter');
        await expect.poll(() => dialogs.messages.length).toBe(1);
        await page.waitForLoadState('networkidle');
        expect(posts).toEqual([]);
        const info = await focusInfo(page);
        test.info().annotations.push({type: 'focus-after-cancelled-bulk-delete', description: JSON.stringify(info)});
        expect(info.inGrid, JSON.stringify(info)).toBe(true);
        expect(groupData.read().map(row => row.id)).toContain(group.id);
    });

    test('the customer count link is operated with the keyboard', async ({page, groupData}) => {
        const [group] = groupData.groups;
        groupData.addCustomers(group.id, 2);
        await openGrid(page);
        await lokiSearch(page, group.name);
        const link = groupRow(page, group.id).getByRole('link', {name: `Show 2 customers of group ${group.name}`, exact: true});
        await rowCheckbox(page, group.id).focus();
        await reachByTab(page, link);
        await link.press('Enter');
        await expect(page).toHaveURL(/\/customer\/index\//);
        await expect(page.getByRole('heading', {name: 'Customers', exact: true}).first()).toBeVisible();
    });

    test('an inline save is announced in the live region of the grid', async ({page, groupData}) => {
        const [group] = groupData.groups;
        const renamed = `${groupData.marker}-kbd`;
        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        const region = page.locator('[role="status"][id$="-notice"]');
        await expect(region).toHaveCount(1);
        await expect(region).toHaveText('');
        const editor = inlineEditor(page, group.id, 'name');
        await editor.trigger.focus();
        await editor.trigger.press('Enter');
        await editor.field.fill(renamed);
        await editor.save.focus();
        await editor.save.press('Enter');

        await expect.poll(() => groupData.read().find(row => row.id === group.id)?.name).toBe(renamed);
        await expect(region).not.toHaveText('', {timeout: 15_000});
        const announced = await region.innerText();
        test.info().annotations.push({type: 'inline-save-announcement', description: announced});
        expect(announced).toMatch(/^Saved: Group, record \d+$/);
        await expect(region).toHaveAttribute('aria-live', 'polite');
    });

    test('after an inline save the focus returns to the Edit button of the saved cell', async ({page, groupData}) => {
        const [group] = groupData.groups;
        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        const editor = inlineEditor(page, group.id, 'name');
        await editor.trigger.focus();
        await editor.trigger.press('Enter');
        await editor.field.fill(`${groupData.marker}-focus`);
        await editor.save.focus();
        await editor.save.press('Enter');

        await expect.poll(() => groupData.read().find(row => row.id === group.id)?.name).toBe(`${groupData.marker}-focus`);
        await waitForLokiGrid(page);
        await expect(editor.trigger).toBeFocused();
    });
});
