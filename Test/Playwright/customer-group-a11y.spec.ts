import AxeBuilder from '@axe-core/playwright';
import {Page} from '@playwright/test';
import {expect, test} from './helpers/fixture';
import {bulkMenu, cell, groupRow, openGrid, openGroup, rowCheckbox} from './helpers/customer-group';
import {lokiGrid, lokiSearch, lokiSort, waitForLokiGrid} from './helpers/grid';

test.use({actionTimeout: 20_000});

async function violations(page: Page, scope: string) {
    const results = await new AxeBuilder({page}).include(scope).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    return results.violations.map(violation => ({
        id: violation.id,
        impact: violation.impact,
        nodes: violation.nodes.map(node => node.target.join(' ')).slice(0, 5),
    }));
}

test.describe('Loki customer group accessibility', () => {
    test('the grid is operable with the keyboard alone', async ({page, groupData}) => {
        const [group] = groupData.groups;
        await openGrid(page);
        await lokiSearch(page, group.name);

        const header = lokiGrid(page).locator('th[data-column="customer_group_code"]');
        await header.getByRole('button').focus();
        await expect(header.getByRole('button')).toBeFocused();
        await header.getByRole('button').press('Enter');
        await expect(header).toHaveAttribute('aria-sort', /ascending|descending/);
        await waitForLokiGrid(page);
        await lokiSort(page, 'customer_group_id', 'ASC');

        const checkbox = rowCheckbox(page, group.id);
        await checkbox.focus();
        await checkbox.press('Space');
        await expect(checkbox).toBeChecked();

        const bulk = lokiGrid(page).getByRole('button', {name: 'Bulk actions', exact: true});
        await bulk.focus();
        await bulk.press('Enter');
        await expect(bulk).toHaveAttribute('aria-expanded', 'true');
        await expect(bulkMenu(page).getByRole('button', {name: 'Delete'})).toBeVisible();
        await bulk.press('Escape');

        const selection = lokiGrid(page).getByRole('button', {name: 'Selection options', exact: true});
        await selection.focus();
        await selection.press('Enter');
        await expect(selection).toHaveAttribute('aria-expanded', 'true');

        await expect(groupRow(page, group.id).getByRole('link', {name: 'Edit', exact: true})).toBeVisible();
        const edit = cell(page, group.id, 'actions').getByRole('link', {name: 'Edit', exact: true});
        await edit.focus();
        await edit.press('Enter');
        await expect(page).toHaveURL(/\/loki_customer_group\/index\/edit\/id\//);
    });

    for (const [rule, expectFailure] of [['everything but color-contrast', false], ['color-contrast', true]] as const) {
        test(`axe finds no WCAG A or AA violations of ${rule} in the grid and the form`, async ({page, groupData}) => {
            test.fail(expectFailure, 'FINDINGS S7: row action links are #0072f2 on white, contrast 4.47:1 instead of 4.5:1');
            const [group] = groupData.groups;
            await openGrid(page);
            await lokiSearch(page, group.name);
            const grid = await violations(page, '.loki-grid');
            await openGroup(page, group.id, group.name);
            const form = await violations(page, '.loki-form');
            const only = (list: typeof grid) => list.filter(item => (item.id === 'color-contrast') === expectFailure);
            expect({grid: only(grid), form: only(form)}).toEqual({grid: [], form: []});
        });
    }
});
