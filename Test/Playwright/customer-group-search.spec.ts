import {Page} from '@playwright/test';
import {expect, GroupRow, test} from './helpers/fixture';
import {sql} from './helpers/admin';
import {applyFilters, nextPage, openGrid, setPageSize} from './helpers/customer-group';
import {lokiGrid, lokiRowIds, lokiSearch, lokiTotal, waitForLokiGrid} from './helpers/grid';

function ids(groups: GroupRow[]): string[] {
    return groups.map(group => group.id);
}

async function expectRows(page: Page, expected: string[]): Promise<void> {
    await expect.poll(() => lokiTotal(page)).toBe(expected.length);
    expect((await lokiRowIds(page)).sort()).toEqual([...expected].sort());
}

test.describe('Loki customer group keyword search', () => {
    test('matches part of a group name or of a tax class name', async ({page, groupData}) => {
        const {marker, groups, taxClasses} = groupData;
        await openGrid(page);

        const byName = groups.filter(group => group.name.includes(`${marker}-1`));
        expect(byName).toHaveLength(10);
        await lokiSearch(page, `${marker.slice(3)}-1`);
        await expectRows(page, ids(byName));

        const taxB = taxClasses.find(taxClass => taxClass.name.endsWith('-tax-b'))!;
        const byTax = groups.filter(group => group.taxClassId === taxB.id);
        await lokiSearch(page, `${marker.slice(3)}-tax-b`);
        await expectRows(page, ids(byTax));

        const named = groups.find(group => group.taxClassId !== taxB.id && group.name === `${marker}-01`)!;
        sql(`UPDATE customer_group SET customer_group_code='${marker}-tax-b-x' WHERE customer_group_id=${Number(named.id)}`);
        await openGrid(page);
        await lokiSearch(page, `${marker}-tax-b`);
        await expectRows(page, ids([...byTax, named]));
    });

    test('combines with column filters, survives paging and is restored after reload', async ({page, groupData}) => {
        const {marker, groups, taxClasses} = groupData;
        const taxA = taxClasses.find(taxClass => taxClass.name.endsWith('-tax-a'))!;
        const expected = groups.filter(group => group.taxClassId === taxA.id);
        expect(expected).toHaveLength(17);

        await openGrid(page);
        await lokiSearch(page, marker);
        await expect.poll(() => lokiTotal(page)).toBe(groups.length);
        await applyFilters(page, taxA.id);
        await expect.poll(() => lokiTotal(page)).toBe(expected.length);
        await setPageSize(page, 10);

        const firstPage = await lokiRowIds(page);
        expect(firstPage).toHaveLength(10);
        await nextPage(page);
        const secondPage = await lokiRowIds(page);
        expect(secondPage).toHaveLength(7);
        expect([...firstPage, ...secondPage].sort()).toEqual(ids(expected).sort());
        await expect(lokiGrid(page).locator('#grid-search')).toHaveValue(marker);

        await applyFilters(page, taxA.id, `${marker}-0`);
        const narrowed = expected.filter(group => group.name.startsWith(`${marker}-0`));
        await expectRows(page, ids(narrowed));

        await page.reload();
        await waitForLokiGrid(page);
        await expect(lokiGrid(page).locator('#grid-search')).toHaveValue(marker);
        await expectRows(page, ids(narrowed));
    });
});
