import {Page} from '@playwright/test';
import {expect, test} from './helpers/fixture';
import {sqlRows, lokiGrid, waitForLokiGrid} from './helpers/grid';
import {openGrid, watchPosts} from './helpers/customer-group';

const CONFIRMATION = 'Delete the selected customer groups? No customers need to be reassigned. Protected groups will be kept.';

async function select(page: Page, ids: string[]): Promise<void> {
    for (const id of ids) {
        const checkbox = lokiGrid(page).locator(`input[data-action="select-row"][data-row-id="${id}"]`);
        await checkbox.press('Space');
        await expect(checkbox).toBeChecked();
    }
}

async function chooseDelete(page: Page): Promise<void> {
    await lokiGrid(page).getByRole('button', {name: 'Actions'}).press('Enter');
    await lokiGrid(page).locator('[data-role="mass-actions"]').getByRole('listitem').filter({hasText: 'Delete'}).click();
}

function coreGroups(): string[][] {
    return sqlRows('SELECT customer_group_id,customer_group_code,tax_class_id FROM customer_group '
        + 'WHERE customer_group_id<=3 ORDER BY customer_group_id');
}

test.describe('Loki customer group bulk delete', () => {
    test('cancelling the confirmation deletes nothing', async ({page, groupData}) => {
        const before = groupData.read();
        const core = coreGroups();
        await openGrid(page);
        await select(page, [groupData.groups[0].id, groupData.groups[1].id]);
        const posts = watchPosts(page, '/massDelete/');

        const messages: string[] = [];
        page.on('dialog', async dialog => {
            messages.push(dialog.message());
            await dialog.dismiss();
        });
        await chooseDelete(page);
        await expect.poll(() => messages).toEqual([CONFIRMATION]);
        await page.waitForLoadState('networkidle');

        expect(posts).toEqual([]);
        expect(groupData.read()).toEqual(before);
        expect(coreGroups()).toEqual(core);
    });

    test('deletes eligible groups and reports and keeps protected ones', async ({page, groupData}) => {
        const [first, second] = groupData.groups;
        const before = groupData.read();
        const core = coreGroups();
        expect(core.map(row => row[0])).toEqual(expect.arrayContaining(['0', '1']));

        await openGrid(page);
        await select(page, ['0', '1', first.id, second.id]);
        const messages: string[] = [];
        page.on('dialog', async dialog => {
            messages.push(dialog.message());
            await dialog.accept();
        });
        await chooseDelete(page);

        for (const message of [
            'Customer group #0: Cannot delete group.',
            'Customer group #1: Cannot delete group.',
            `Customer group #${first.id} was deleted.`,
            `Customer group #${second.id} was deleted.`,
        ]) {
            await expect(page.getByText(message, {exact: true}).filter({visible: true}).first()).toBeVisible();
        }
        await waitForLokiGrid(page);
        expect(messages).toEqual([CONFIRMATION]);
        expect(groupData.read()).toEqual(before.filter(group => group.id !== first.id && group.id !== second.id));
        expect(coreGroups()).toEqual(core);
    });
});
