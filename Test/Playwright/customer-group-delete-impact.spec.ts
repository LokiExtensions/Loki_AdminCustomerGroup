import {expect, test} from './helpers/fixture';
import {
    anyMessage, chooseBulkAction, deselectAllRows, dialogControl, openGrid, openGroup, rowCheckbox, selectAllAcrossPages,
    selectRows, setPageSize, watchPosts,
} from './helpers/customer-group';
import {lokiGrid, lokiSearch, waitForLokiGrid} from './helpers/grid';

test.use({actionTimeout: 20_000});

const DEFAULT_GROUP = 'General';

function reassign(count: number): string {
    if (count === 0) {
        return 'No customers need to be reassigned.';
    }
    return count === 1
        ? `1 customer will be reassigned to the default group "${DEFAULT_GROUP}".`
        : `${count} customers will be reassigned to the default group "${DEFAULT_GROUP}".`;
}

function bulkConfirmation(count: number): string {
    return `Delete the selected customer groups? ${reassign(count)} Protected groups will be kept.`;
}

test.describe('Loki customer group delete impact', () => {
    test('the form names the customers and the default group and moves them on confirmation', async ({page, groupData}) => {
        const [group, other] = groupData.groups;
        groupData.addCustomers(group.id, 3);
        groupData.addCustomers(other.id, 1);
        const before = groupData.read();

        await openGroup(page, group.id, group.name);
        const url = page.url();
        const posts = watchPosts(page, '/loki_components/');
        const dialogs = dialogControl(page);
        const deleteButton = page.getByRole('button', {name: 'Delete', exact: true});

        await deleteButton.click();
        await expect.poll(() => dialogs.messages).toEqual([
            `Delete customer group "${group.name}" (ID ${group.id})? ${reassign(3)}`,
        ]);
        await expect(deleteButton).toBeFocused();
        await page.waitForLoadState('networkidle');
        await expect(page).toHaveURL(url);
        expect(posts).toEqual([]);
        expect(groupData.read()).toEqual(before);
        expect(groupData.readCustomers().filter(customer => customer.groupId === group.id)).toHaveLength(3);

        dialogs.accept = true;
        await deleteButton.click();
        await expect(page).toHaveURL(/\/loki_customer_group\/index\/index\//);
        await waitForLokiGrid(page);
        await expect(anyMessage(page, `3 customers were moved to the default group "${DEFAULT_GROUP}".`)).toBeVisible();

        expect(groupData.read()).toEqual(before.filter(row => row.id !== group.id));
        const customers = groupData.readCustomers();
        expect(customers.filter(customer => customer.email.includes(`-g${group.id}-`)).map(customer => customer.groupId))
            .toEqual(['1', '1', '1']);
        expect(customers.filter(customer => customer.email.includes(`-g${other.id}-`)).map(customer => customer.groupId))
            .toEqual([other.id]);
    });

    test('the bulk confirmation counts the customers of the selected groups only', async ({page, groupData}) => {
        const [first, second, third, empty] = groupData.groups;
        groupData.addCustomers(first.id, 2);
        groupData.addCustomers(second.id, 3);
        groupData.addCustomers(third.id, 1);
        const before = groupData.read();
        const customers = groupData.readCustomers();

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        const posts = watchPosts(page, '/massDelete/');
        const dialogs = dialogControl(page);

        const expectConfirmation = async (expected: string[]) => {
            await chooseBulkAction(page, 'Delete');
            await expect.poll(() => dialogs.messages).toEqual(expected);
        };

        await selectRows(page, [first.id, second.id]);
        await expectConfirmation([bulkConfirmation(5)]);
        await selectRows(page, [third.id]);
        await expectConfirmation([bulkConfirmation(5), bulkConfirmation(6)]);
        await deselectAllRows(page);
        await selectRows(page, [third.id]);
        await expectConfirmation([bulkConfirmation(5), bulkConfirmation(6), bulkConfirmation(1)]);
        await deselectAllRows(page);
        await selectRows(page, [empty.id]);
        await expectConfirmation([bulkConfirmation(5), bulkConfirmation(6), bulkConfirmation(1), bulkConfirmation(0)]);

        await page.waitForLoadState('networkidle');
        expect(posts).toEqual([]);
        expect(groupData.read()).toEqual(before);
        expect(groupData.readCustomers()).toEqual(customers);
    });

    test('select all across pages with an exclusion counts and moves the right customers', async ({page, groupData}) => {
        const [first, second, third] = groupData.groups;
        groupData.addCustomers(first.id, 2);
        groupData.addCustomers(second.id, 3);
        groupData.addCustomers(third.id, 1);

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        await setPageSize(page, 20);
        await selectAllAcrossPages(page);
        await expect(lokiGrid(page).getByText(`(${groupData.groups.length} selected)`)).toBeVisible();
        await rowCheckbox(page, second.id).uncheck();
        await expect(lokiGrid(page).getByText(`(${groupData.groups.length - 1} selected)`)).toBeVisible();

        const dialogs = dialogControl(page);
        dialogs.accept = false;
        await chooseBulkAction(page, 'Delete');
        await expect.poll(() => dialogs.messages).toEqual([bulkConfirmation(3)]);
        expect(groupData.read()).toHaveLength(groupData.groups.length);

        dialogs.accept = true;
        await chooseBulkAction(page, 'Delete');
        await expect(anyMessage(page, `3 customers were moved to the default group "${DEFAULT_GROUP}".`)).toBeVisible();
        await waitForLokiGrid(page);

        expect(dialogs.messages).toEqual([bulkConfirmation(3), bulkConfirmation(3)]);
        expect(groupData.read().map(group => group.id)).toEqual([second.id]);
        const customers = groupData.readCustomers();
        expect(customers.filter(customer => !customer.email.includes(`-g${second.id}-`)).map(customer => customer.groupId))
            .toEqual(['1', '1', '1']);
        expect(customers.filter(customer => customer.email.includes(`-g${second.id}-`)).map(customer => customer.groupId))
            .toEqual([second.id, second.id, second.id]);
    });

    test('protected groups are not counted, kept and reported', async ({page, groupData}) => {
        const [group] = groupData.groups;
        groupData.addCustomers(group.id, 2);

        await openGrid(page);
        await lokiSearch(page, '');
        await selectRows(page, ['0', '1', group.id]);
        const dialogs = dialogControl(page);
        dialogs.accept = true;
        await chooseBulkAction(page, 'Delete');

        await expect(anyMessage(page, 'Customer group #0: Cannot delete group.')).toBeVisible();
        await expect(anyMessage(page, 'Customer group #1: Cannot delete group.')).toBeVisible();
        await expect(anyMessage(page, `Customer group #${group.id} was deleted.`)).toBeVisible();
        await expect(anyMessage(page, `2 customers were moved to the default group "${DEFAULT_GROUP}".`)).toBeVisible();
        expect(dialogs.messages).toEqual([bulkConfirmation(2)]);
        await waitForLokiGrid(page);
        await expect(lokiGrid(page).locator('tr[data-item-id="0"]')).toBeVisible();
        await expect(lokiGrid(page).locator('tr[data-item-id="1"]')).toBeVisible();
    });

    for (const [id, name] of [['0', 'NOT LOGGED IN'], ['1', DEFAULT_GROUP]] as const) {
        test(`the form refuses to delete the protected group ${name}`, async ({page}) => {
            await openGroup(page, id, name);
            await expect(page.getByRole('button', {name: 'Delete', exact: true})).toHaveCount(0);

            const dialogs = dialogControl(page);
            dialogs.accept = true;
            await page.evaluate(() => {
                const form = document.querySelector('.loki-form') as Element;
                (window as unknown as {Alpine: {$data: (el: Element) => {deleteAction: () => void}}}).Alpine.$data(form).deleteAction();
            });
            await expect(page.getByText(/Cannot delete group|You can't delete group/).filter({visible: true}).first()).toBeVisible();
            await expect(page).toHaveURL(/\/loki_customer_group\/index\/edit\//);
        });
    }
});
