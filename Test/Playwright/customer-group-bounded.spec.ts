import {Page} from '@playwright/test';
import {expect, GroupData, test} from './helpers/fixture';
import {sql} from './helpers/admin';
import {
    anyMessage, chooseBulkAction, dialogControl, openGrid, selectAllAcrossPages, setPageSize,
} from './helpers/customer-group';
import {lokiSearch, lokiTotal, waitForLokiGrid} from './helpers/grid';

test.use({actionTimeout: 30_000});
test.setTimeout(480_000);

const MAX_GROUPS = 500;
const MAX_CUSTOMERS = 5000;
const MAX_LENGTH = 32;

function copyName(source: string, attempt = 1): string {
    const suffix = attempt > 1 ? ` (${attempt})` : '';
    return `Copy of ${source.slice(0, MAX_LENGTH - 'Copy of '.length - suffix.length).trimEnd()}${suffix}`;
}

function bulkGroups(groupData: GroupData): {id: string; name: string; taxClassId: string}[] {
    return groupData.findGroups(`${groupData.marker}-bulk-`);
}

async function selectEverything(page: Page, keyword: string): Promise<void> {
    await openGrid(page);
    await lokiSearch(page, keyword);
    await setPageSize(page, 200);
    await selectAllAcrossPages(page);
}

test.describe('Loki customer group bounded bulk requests', () => {
    test('a bulk delete of more than 500 groups processes 500 and lists the others to run again', async ({page, groupData}) => {
        groupData.addBulkGroups(MAX_GROUPS + 30, 'a');
        expect(bulkGroups(groupData)).toHaveLength(MAX_GROUPS + 30);

        await selectEverything(page, `${groupData.marker}-bulk-`);
        const dialogs = dialogControl(page);
        dialogs.accept = true;
        await chooseBulkAction(page, 'Delete');
        const notice = anyMessage(page, /^Not processed \(30\): /);
        await expect(notice).toBeVisible({timeout: 240_000});
        const text = await notice.innerText();
        expect(text).toContain('and 10 more');
        expect(text).toContain(`One request deletes at most ${MAX_GROUPS} groups and moves at most ${MAX_CUSTOMERS} customers; run the action again.`);

        const left = bulkGroups(groupData);
        expect(left).toHaveLength(30);
        const listed = [...text.matchAll(/#(\d+)/g)].map(match => match[1]);
        expect(listed).toHaveLength(20);
        expect(left.map(group => group.id)).toEqual(expect.arrayContaining(listed));

        await waitForLokiGrid(page);
        await selectAllAcrossPages(page);
        await chooseBulkAction(page, 'Delete');
        await expect.poll(() => bulkGroups(groupData).length, {timeout: 120_000}).toBe(0);
        await expect(anyMessage(page, /^Not processed/)).toHaveCount(0);
    });

    test('a bulk tax class change of more than 500 groups changes 500 and lists the others to run again', async ({page, groupData}) => {
        const [from, to] = [groupData.taxClasses.find(taxClass => taxClass.name.endsWith('-tax-a'))!, groupData.taxClasses.find(taxClass => taxClass.name.endsWith('-tax-b'))!];
        groupData.addBulkGroups(MAX_GROUPS + 30, 'a');

        await selectEverything(page, `${groupData.marker}-bulk-`);
        const dialogs = dialogControl(page);
        dialogs.accept = true;
        await chooseBulkAction(page, to.name, 'Change Tax Class');
        const notice = anyMessage(page, /^Not processed \(30\): /);
        await expect(notice).toBeVisible({timeout: 240_000});
        const text = await notice.innerText();
        expect(text).toContain('and 10 more');
        expect(text).toContain(`One request changes at most ${MAX_GROUPS} groups; run the action again.`);
        await expect(anyMessage(page, `${MAX_GROUPS} customer groups now use the tax class "${to.name}": `)).toBeVisible();

        const groups = bulkGroups(groupData);
        expect(groups.filter(group => group.taxClassId === to.id)).toHaveLength(MAX_GROUPS);
        const left = groups.filter(group => group.taxClassId === from.id);
        expect(left).toHaveLength(30);
        const listed = [...text.matchAll(/#(\d+)/g)].map(match => match[1]);
        expect(left.map(group => group.id)).toEqual(expect.arrayContaining(listed));
    });

    test('a group with more than 5000 customers is refused, the others are deleted and the customers are kept', async ({page, groupData}) => {
        const [huge, small] = groupData.groups;
        groupData.addManyCustomers(huge.id, MAX_CUSTOMERS + 1);
        groupData.addCustomers(small.id, 2);
        expect(groupData.countCustomers(huge.id)).toBe(MAX_CUSTOMERS + 1);

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        await expect(page.locator(`tr[data-item-id="${huge.id}"]`)).toContainText(String(MAX_CUSTOMERS + 1));
        await page.locator(`input[data-action="select-row"][data-row-id="${huge.id}"]`).check();
        await page.locator(`input[data-action="select-row"][data-row-id="${small.id}"]`).check();
        const dialogs = dialogControl(page);
        dialogs.accept = true;
        await chooseBulkAction(page, 'Delete');

        await expect(anyMessage(page, `Customer group #${huge.id}: It has ${MAX_CUSTOMERS + 1} customers, more than the ${MAX_CUSTOMERS} that one request can move to the default group. Move some of them to another group first.`)).toBeVisible();
        await expect(anyMessage(page, `Customer group #${small.id} was deleted.`)).toBeVisible();
        const remaining = groupData.read().map(group => group.id);
        expect(remaining).toContain(huge.id);
        expect(remaining).not.toContain(small.id);
        expect(groupData.countCustomers(huge.id)).toBe(MAX_CUSTOMERS + 1);
        expect(groupData.readCustomers().filter(customer => customer.groupId === small.id)).toEqual([]);
        expect(groupData.readCustomers().filter(customer => customer.groupId === '1')).toHaveLength(2);
    });

    test('groups that together hold more than 5000 customers are deleted in several requests', async ({page, groupData}) => {
        const [first, second] = groupData.groups;
        groupData.addManyCustomers(first.id, 3000);
        groupData.addManyCustomers(second.id, 3000);

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        await page.locator(`input[data-action="select-row"][data-row-id="${first.id}"]`).check();
        await page.locator(`input[data-action="select-row"][data-row-id="${second.id}"]`).check();
        const dialogs = dialogControl(page);
        dialogs.accept = true;
        await chooseBulkAction(page, 'Delete');

        await expect(anyMessage(page, `Customer group #${first.id} was deleted.`)).toBeVisible({timeout: 120_000});
        await expect(anyMessage(page, new RegExp(`^Not processed \\(1\\): #${second.id}\\. One request deletes at most`))).toBeVisible();
        const ids = groupData.read().map(group => group.id);
        expect(ids).not.toContain(first.id);
        expect(ids).toContain(second.id);
        expect(groupData.countCustomers(second.id)).toBe(3000);
        expect(groupData.readCustomers().filter(customer => customer.groupId === '1')).toHaveLength(3000);

        await lokiSearch(page, second.name);
        await page.locator(`input[data-action="select-row"][data-row-id="${second.id}"]`).check();
        await chooseBulkAction(page, 'Delete');
        await expect(anyMessage(page, `Customer group #${second.id} was deleted.`)).toBeVisible({timeout: 120_000});
        expect(groupData.read().map(group => group.id)).not.toContain(second.id);
        expect(groupData.readCustomers().filter(customer => customer.groupId === '1')).toHaveLength(6000);
    });

    test('the twelfth copy is numbered (12) after eleven copies exist', async ({page, groupData}) => {
        const [source] = groupData.groups;
        const values = Array.from({length: 11}, (_, index) => `('${copyName(source.name, index + 1)}', ${Number(source.taxClassId)})`);
        sql(`INSERT INTO customer_group (customer_group_code, tax_class_id) VALUES ${values.join(',')}`);

        await openGrid(page);
        await lokiSearch(page, source.name);
        await page.locator(`tr[data-item-id="${source.id}"]`).getByRole('link', {name: 'Duplicate', exact: true}).click();
        const expected = copyName(source.name, 12);
        await expect(anyMessage(page, `Customer group "${expected}" (ID `)).toBeVisible();
        expect(groupData.findGroups('Copy of ').filter(group => group.name === expected)).toHaveLength(1);
        expect(expected.length).toBeLessThanOrEqual(MAX_LENGTH);
    });

    test('nothing is created when all 99 numbered copy names are taken', async ({page, groupData}) => {
        const [source] = groupData.groups;
        const values = Array.from({length: 99}, (_, index) => `('${copyName(source.name, index + 1)}', ${Number(source.taxClassId)})`);
        sql(`INSERT INTO customer_group (customer_group_code, tax_class_id) VALUES ${values.join(',')}`);
        const copies = () => groupData.findGroups('Copy of ').filter(group => group.name.includes(source.name.slice(0, 16)));
        const before = copies().length;
        expect(before).toBe(99);

        await openGrid(page);
        await lokiSearch(page, source.name);
        await page.locator(`tr[data-item-id="${source.id}"]`).getByRole('link', {name: 'Duplicate', exact: true}).click();
        await expect(anyMessage(page, 'A unique name for the copy could not be found.')).toBeVisible();
        expect(copies()).toHaveLength(before);
        expect(await lokiTotal(page)).toBeGreaterThan(0);
    });
});
