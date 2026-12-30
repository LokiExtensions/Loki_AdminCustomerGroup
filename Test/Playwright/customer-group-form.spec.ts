import {Page} from '@playwright/test';
import {expect, GroupData, test} from './helpers/fixture';
import {gotoMenuLink} from './helpers/admin';
import {
    exclusionsField, fillName, nameField, openGroup, openNewGroup, saveGroup, taxField, watchPosts,
} from './helpers/customer-group';
import {waitForCoreGrid, coreGrid, waitForLokiGrid} from './helpers/grid';

const FORM_ENDPOINT = '/loki_components/';
const INDEX_URL = /\/loki_customer_group\/index\/index\//;
const EDIT_URL = /\/loki_customer_group\/index\/edit\//;

function findByName(groupData: GroupData, name: string) {
    return groupData.read().find(group => group.name === name);
}

function exclusionsOf(groupData: GroupData, id: string): string[] {
    return groupData.readExclusions().filter(row => row.groupId === id).map(row => row.websiteId);
}

async function save(page: Page): Promise<void> {
    await page.getByRole('button', {name: 'Save Customer Group', exact: true}).press('Enter');
}

test.describe('Loki customer group form', () => {
    test('creates a group with tax class and website exclusion', async ({page, groupData}) => {
        const name = `${groupData.marker}-new`;
        const taxClass = groupData.taxClasses[1];
        const website = groupData.websites[0];

        await openNewGroup(page);
        await fillName(page, name);
        await taxField(page).selectOption(taxClass.id);
        await exclusionsField(page).selectOption([website.id]);
        await saveGroup(page);

        const created = findByName(groupData, name);
        expect(created).toMatchObject({name, taxClassId: taxClass.id});
        expect(exclusionsOf(groupData, created!.id)).toEqual([website.id]);

        await openGroup(page, created!.id, name);
        await expect(nameField(page)).toHaveValue(name);
        await expect(taxField(page)).toHaveValue(taxClass.id);
        await expect(exclusionsField(page)).toHaveValues([website.id]);
    });

    test('persists an edited tax class and set and cleared exclusions', async ({page, groupData}) => {
        const group = groupData.groups[0];
        const otherTaxClass = groupData.taxClasses.find(taxClass => taxClass.id !== group.taxClassId)!;
        const website = groupData.websites[0];

        await openGroup(page, group.id, group.name);
        await taxField(page).selectOption(otherTaxClass.id);
        await exclusionsField(page).selectOption([website.id]);
        await saveGroup(page);
        expect(findByName(groupData, group.name)?.taxClassId).toBe(otherTaxClass.id);
        expect(exclusionsOf(groupData, group.id)).toEqual([website.id]);

        await openGroup(page, group.id, group.name);
        await expect(taxField(page)).toHaveValue(otherTaxClass.id);
        await expect(exclusionsField(page)).toHaveValues([website.id]);
        await taxField(page).selectOption(group.taxClassId);
        await exclusionsField(page).selectOption([]);
        await saveGroup(page);
        expect(findByName(groupData, group.name)?.taxClassId).toBe(group.taxClassId);
        expect(exclusionsOf(groupData, group.id)).toEqual([]);

        await openGroup(page, group.id, group.name);
        await expect(taxField(page)).toHaveValue(group.taxClassId);
        await expect(exclusionsField(page)).toHaveValues([]);
    });

    test('Back discards unsaved changes', async ({page, groupData}) => {
        const group = groupData.groups[0];
        const before = groupData.read();

        await openGroup(page, group.id, group.name);
        const posts = watchPosts(page, FORM_ENDPOINT);
        await fillName(page, `${groupData.marker}-discard`);
        await taxField(page).selectOption(groupData.taxClasses[1].id);
        await exclusionsField(page).selectOption([groupData.websites[0].id]);
        await page.getByRole('button', {name: 'Back', exact: true}).press('Enter');

        await expect(page).toHaveURL(INDEX_URL);
        await waitForLokiGrid(page);
        expect(posts.filter(url => url.includes('/loki_components/index/html'))).toEqual([]);
        expect(groupData.read()).toEqual(before);
        expect(groupData.readExclusions()).toEqual([]);
    });

    for (const mode of ['create', 'edit'] as const) {
        test(`rejects empty, whitespace and duplicate names on ${mode}`, async ({page, groupData}) => {
            const group = groupData.groups[0];
            const duplicate = groupData.groups[1].name;
            const before = groupData.read();

            if (mode === 'create') {
                await openNewGroup(page);
                await taxField(page).selectOption(group.taxClassId);
            } else {
                await openGroup(page, group.id, group.name);
            }

            const posts = watchPosts(page, FORM_ENDPOINT);
            await fillName(page, '');
            await save(page);
            await expect(nameField(page)).toBeFocused();
            expect(await nameField(page).evaluate((input: HTMLInputElement) => input.validationMessage)).not.toBe('');
            await expect(page).toHaveURL(EDIT_URL);
            expect(posts).toEqual([]);
            expect(groupData.read()).toEqual(before);

            const rejections = [
                {value: '   ', message: '"Group Name" is a required field.'},
                {value: duplicate, message: 'Customer Group already exists.'},
            ];
            for (const {value, message} of rejections) {
                await fillName(page, value);
                await save(page);
                await expect(page.getByText(message).filter({visible: true}).first()).toBeVisible();
                await expect(page).toHaveURL(EDIT_URL);
                await expect(page.locator('.loki-form')).toBeVisible();
                expect(groupData.read()).toEqual(before);
            }
        });
    }

    test('Delete asks for confirmation and deletes only that group when accepted', async ({page, groupData}) => {
        const group = groupData.groups[0];
        const before = groupData.read();
        const message = `Delete customer group "${group.name}" (ID ${group.id})? `
            + 'Customers in this group will be reassigned to their default group.';

        await openGroup(page, group.id, group.name);
        const url = page.url();
        const posts = watchPosts(page, FORM_ENDPOINT);
        const deleteButton = page.getByRole('button', {name: 'Delete', exact: true});

        page.once('dialog', async dialog => {
            expect(dialog.type()).toBe('confirm');
            expect(dialog.message()).toBe(message);
            await dialog.dismiss();
        });
        await deleteButton.press('Enter');
        await expect(deleteButton).toBeFocused();
        await page.waitForLoadState('networkidle');
        await expect(page).toHaveURL(url);
        expect(posts).toEqual([]);
        expect(groupData.read()).toEqual(before);

        page.once('dialog', dialog => dialog.accept());
        await deleteButton.press('Enter');
        await expect(page).toHaveURL(INDEX_URL);
        await waitForLokiGrid(page);
        expect(groupData.read()).toEqual(before.filter(row => row.id !== group.id));
    });

    test('the guest group has a disabled name and no Delete button', async ({page}) => {
        await openGroup(page, '0', 'NOT LOGGED IN');
        await expect(nameField(page)).toBeDisabled();
        await expect(nameField(page)).toHaveValue('NOT LOGGED IN');
        await expect(page.getByRole('button', {name: 'Save Customer Group', exact: true})).toBeVisible();
        await expect(page.getByRole('button', {name: 'Delete', exact: true})).toHaveCount(0);
    });

    test('the native Magento create and edit pages stay native', async ({page, groupData}) => {
        const group = groupData.groups[0];
        const renamed = `${groupData.marker}-native`;

        await gotoMenuLink(page, 'customer/group/');
        await waitForCoreGrid(page, 'customer_group_listing');
        await page.getByRole('button', {name: 'Add New Customer Group', exact: true}).click();
        await expect(page).toHaveURL(/\/customer\/group\/new\//);
        await expect(page.getByRole('heading', {name: 'New Customer Group', level: 1})).toBeVisible();
        await expect(page.locator('input[name="code"]')).toBeVisible();
        await expect(page.locator('.loki-form')).toHaveCount(0);
        await page.waitForLoadState('networkidle');
        await page.getByRole('button', {name: 'Back'}).click();
        await expect(page).toHaveURL(/\/customer\/group\/(index\/)?key\//, {timeout: 60_000});
        await waitForCoreGrid(page, 'customer_group_listing');

        const row = coreGrid(page, 'customer_group_listing').locator('tbody tr.data-row')
            .filter({has: page.getByText(group.name, {exact: true})});
        await row.getByRole('button', {name: 'Select'}).click();
        await row.getByRole('link', {name: 'Edit'}).click();
        await expect(page).toHaveURL(new RegExp(`/customer/group/edit/id/${group.id}/`));
        await expect(page.locator('.loki-form')).toHaveCount(0);
        await expect(page.locator('input[name="code"]')).toHaveValue(group.name);
        await page.waitForLoadState('networkidle');
        await page.locator('input[name="code"]').fill(renamed);
        await page.getByRole('button', {name: 'Save Customer Group'}).click();
        await expect(page).toHaveURL(/\/customer\/group\/(index\/)?key\//, {timeout: 60_000});
        await expect(page.getByText('You saved the customer group.')).toBeVisible();
        expect(groupData.read().find(item => item.id === group.id)?.name).toBe(renamed);
    });
});
