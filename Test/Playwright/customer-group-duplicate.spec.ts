import {Page} from '@playwright/test';
import {expect, GroupData, test} from './helpers/fixture';
import {adminLogin, formKey, seedLimitedAdmin, sql, unkeyedUrl} from './helpers/admin';
import {
    anyMessage, cell, excludeWebsites, exclusionsField, groupRow, nameField, openGrid, openGroup, taxField,
} from './helpers/customer-group';
import {lokiGrid, lokiSearch, waitForLokiForm, waitForLokiGrid} from './helpers/grid';

test.use({actionTimeout: 20_000});

const MAX_LENGTH = 32;

function copyName(source: string, attempt = 1): string {
    const suffix = attempt > 1 ? ` (${attempt})` : '';
    return `Copy of ${source.slice(0, MAX_LENGTH - 'Copy of '.length - suffix.length).trimEnd()}${suffix}`;
}

async function duplicateFromGrid(page: Page, id: string): Promise<void> {
    await groupRow(page, id).getByRole('link', {name: 'Duplicate', exact: true}).click();
    await waitForLokiGrid(page);
}

function copiesOf(groupData: GroupData, source: string) {
    return groupData.findGroups('Copy of ').filter(group => group.name.includes(source.slice(0, 16)));
}

test.describe('Loki customer group duplicate', () => {
    test('the grid row action copies the tax class and the exclusions under a unique name', async ({page, groupData}) => {
        const [source] = groupData.groups;
        const website = groupData.websites[0];
        excludeWebsites([source.id], website.id);

        await openGrid(page);
        await lokiSearch(page, source.name);
        await duplicateFromGrid(page, source.id);
        const first = copyName(source.name);
        await expect(anyMessage(page, `Customer group "${first}" (ID `)).toBeVisible();
        let copies = groupData.findGroups(first);
        expect(copies).toHaveLength(1);
        expect(copies[0]).toMatchObject({name: first, taxClassId: source.taxClassId});
        expect(groupData.readExclusions().filter(row => row.groupId === copies[0].id).map(row => row.websiteId))
            .toEqual([website.id]);
        expect(groupData.read().find(group => group.id === source.id)).toEqual(source);

        await lokiSearch(page, source.name);
        await duplicateFromGrid(page, source.id);
        const second = copyName(source.name, 2);
        expect(second).not.toBe(first);
        await expect(anyMessage(page, `Customer group "${second}" (ID `)).toBeVisible();
        expect(groupData.findGroups('Copy of ').filter(group => group.name === second)).toHaveLength(1);
        expect(second.length).toBeLessThanOrEqual(MAX_LENGTH);
        await expect(cell(page, copies[0].id, 'websites')).toHaveText(website.name);
    });

    test('a name of the maximum length is shortened, never beyond 32 characters', async ({page, groupData}) => {
        const longName = `${groupData.marker}-`.padEnd(MAX_LENGTH, 'x');
        const taxClass = groupData.taxClasses[1];
        sql(`INSERT INTO customer_group (customer_group_code, tax_class_id) VALUES ('${longName}', ${Number(taxClass.id)})`);
        const [source] = groupData.findGroups(longName);
        expect(source.name).toHaveLength(MAX_LENGTH);

        await openGrid(page);
        await lokiSearch(page, longName);
        await duplicateFromGrid(page, source.id);
        const expected = copyName(longName);
        expect(expected).toHaveLength(MAX_LENGTH);
        await expect(anyMessage(page, `Customer group "${expected}" (ID `)).toBeVisible();
        await lokiSearch(page, longName);
        await duplicateFromGrid(page, source.id);

        const copies = groupData.findGroups('Copy of ').filter(group => group.name.includes(groupData.marker.slice(0, 12)));
        expect(copies.map(group => group.name)).toEqual([expected, copyName(longName, 2)]);
        for (const copy of copies) {
            expect(copy.name.length).toBeLessThanOrEqual(MAX_LENGTH);
            expect(copy.taxClassId).toBe(taxClass.id);
        }
    });

    test('the form button creates the copy and opens it', async ({page, groupData}) => {
        const [source] = groupData.groups;
        const website = groupData.websites[0];
        excludeWebsites([source.id], website.id);

        await openGroup(page, source.id, source.name);
        await page.getByRole('button', {name: 'Duplicate', exact: true}).click();
        await expect(page).toHaveURL(/\/loki_customer_group\/index\/edit\/id\/\d+\//);
        await waitForLokiForm(page);

        const expected = copyName(source.name);
        await expect(nameField(page)).toHaveValue(expected);
        await expect(taxField(page)).toHaveValue(source.taxClassId);
        await expect(exclusionsField(page)).toHaveValues([website.id]);
        await expect(anyMessage(page, `Customer group "${expected}" (ID `)).toBeVisible();
        const copies = groupData.findGroups(expected);
        expect(copies).toHaveLength(1);
        expect(page.url()).toContain(`/id/${copies[0].id}/`);
    });

    test('a view-only role has no Duplicate controls and a direct request is denied', async ({browser, groupData}) => {
        const [source] = groupData.groups;
        const admin = seedLimitedAdmin(['view']);
        const context = await browser.newContext({ignoreHTTPSErrors: true, baseURL: process.env.TEST_URL});
        try {
            const page = await context.newPage();
            await adminLogin(page, admin, {dashboard: false});
            await openGrid(page);
            await lokiSearch(page, source.name);
            await expect(groupRow(page, source.id)).toBeVisible();
            await expect(lokiGrid(page).getByRole('link', {name: 'Duplicate'})).toHaveCount(0);

            await groupRow(page, source.id).getByRole('link', {name: 'Edit', exact: true}).click();
            await waitForLokiForm(page);
            await expect(page.getByRole('button', {name: 'Duplicate', exact: true})).toHaveCount(0);

            const response = await page.request.post(unkeyedUrl(`loki_customer_group/index/duplicate/id/${source.id}`), {
                form: {form_key: await formKey(page), id: source.id},
            });
            expect(response.status()).toBe(403);
            expect(await response.text()).toContain('Sorry, you need permissions to view this content.');
            expect(groupData.findGroups('Copy of ').filter(group => group.name.includes(source.name))).toEqual([]);
        } finally {
            await context.close();
            admin.cleanup();
        }
    });
});
