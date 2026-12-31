import {Page} from '@playwright/test';
import {expect, GroupData, test} from './helpers/fixture';
import {sql} from './helpers/admin';
import {
    answerDialogs, anyMessage, cell, chooseBulkAction, groupRow, nextPage, openGrid, selectAllAcrossPages, rowCheckbox, setPageSize,
} from './helpers/customer-group';
import {lokiGrid, lokiRowIds, lokiSearch, lokiSort, lokiTotal, lokiUpdate, waitForLokiGrid} from './helpers/grid';

const EXCLUDED_COUNT = 8;

test.use({actionTimeout: 20_000});

function excludeWebsite(groupData: GroupData, count: number): string[] {
    const ids = groupData.groups.slice(0, count).map(group => group.id);
    const website = groupData.websites[0].id;
    sql(`INSERT INTO customer_group_excluded_website (customer_group_id, website_id) VALUES `
        + ids.map(id => `(${Number(id)}, ${Number(website)})`).join(','));
    return ids;
}

async function filterByWebsite(page: Page, websiteName: string): Promise<void> {
    const grid = lokiGrid(page);
    if (await grid.getByRole('button', {name: 'Apply Filters', exact: true}).isHidden()) {
        await grid.getByRole('button', {name: /Filters/}).click();
    }
    await grid.getByRole('combobox', {name: 'Excluded Website(s)', exact: true}).selectOption({label: websiteName});
    await lokiUpdate(page, () => grid.getByRole('button', {name: 'Apply Filters', exact: true}).click());
}

test.describe('Loki customer group excluded websites column', () => {
    test('shows the names and cannot be sorted', async ({page, groupData}) => {
        const excluded = excludeWebsite(groupData, EXCLUDED_COUNT);
        const website = groupData.websites[0];

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        await setPageSize(page, 50);

        for (const group of groupData.groups) {
            await expect(cell(page, group.id, 'websites')).toHaveText(excluded.includes(group.id) ? website.name : 'None');
        }
        const header = lokiGrid(page).locator('th[data-column="excluded_websites"]');
        await expect(header).toContainText('Excluded Website(s)');
        await expect(header.getByRole('button')).toHaveCount(0);
        await expect(header).not.toHaveAttribute('aria-sort', /.+/);
    });

    test('filters without duplicating rows and combines with search, sorting, paging and selection', async ({page, groupData}) => {
        const excluded = excludeWebsite(groupData, EXCLUDED_COUNT);
        const website = groupData.websites[0];
        const [kept, ...rest] = groupData.groups.slice(0, EXCLUDED_COUNT);
        const [target] = groupData.taxClasses.filter(taxClass => taxClass.id !== kept.taxClassId);

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        await filterByWebsite(page, website.name);
        await expect.poll(() => lokiTotal(page)).toBe(EXCLUDED_COUNT);
        expect((await lokiRowIds(page)).sort()).toEqual([...excluded].sort());

        await lokiSort(page, 'customer_group_code', 'DESC');
        await setPageSize(page, 5);
        const first = await lokiRowIds(page);
        await nextPage(page);
        const second = await lokiRowIds(page);
        expect(first).toHaveLength(5);
        expect(second).toHaveLength(3);
        const byName = [...groupData.groups.slice(0, EXCLUDED_COUNT)].sort((a, b) => b.name.localeCompare(a.name));
        expect([...first, ...second]).toEqual(byName.map(group => group.id));

        await lokiSearch(page, `${groupData.marker}-0`);
        await expect.poll(() => lokiTotal(page)).toBe(EXCLUDED_COUNT);
        await lokiSearch(page, `${groupData.marker}-07`);
        await expect.poll(() => lokiTotal(page)).toBe(1);
        await lokiSearch(page, groupData.marker);
        await expect.poll(() => lokiTotal(page)).toBe(EXCLUDED_COUNT);

        await setPageSize(page, 10);
        await selectAllAcrossPages(page);
        await expect(lokiGrid(page).getByText(`(${EXCLUDED_COUNT} selected)`)).toBeVisible();
        await rowCheckbox(page, kept.id).uncheck();
        await expect(lokiGrid(page).getByText(`(${EXCLUDED_COUNT - 1} selected)`)).toBeVisible();

        const dialogs = answerDialogs(page, true);
        await chooseBulkAction(page, target.name, 'Change Tax Class');
        const ids = (groups: {id: string}[]) => groups.map(group => `#${group.id}`).sort((a, b) => Number(a.slice(1)) - Number(b.slice(1))).join(', ');
        const changed = rest.filter(group => group.taxClassId !== target.id);
        const already = rest.filter(group => group.taxClassId === target.id);
        await expect(anyMessage(page, `${changed.length} customer groups now use the tax class "${target.name}": ${ids(changed)}.`)).toBeVisible();
        await expect(anyMessage(page, `Already using the tax class "${target.name}" and left as they are: ${ids(already)}.`)).toBeVisible();
        await waitForLokiGrid(page);
        expect(dialogs).toEqual([`Set the tax class of the selected customer groups to "${target.name}"?`]);

        const after = new Map(groupData.read().map(group => [group.id, group.taxClassId]));
        for (const group of groupData.groups) {
            const expected = rest.some(item => item.id === group.id) ? target.id : group.taxClassId;
            expect(after.get(group.id), `group ${group.name}`).toBe(expected);
        }
        await expect(groupRow(page, kept.id)).toBeVisible();
    });
});
