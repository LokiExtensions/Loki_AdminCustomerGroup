import {Page} from '@playwright/test';
import {readFileSync} from 'node:fs';
import {expect, GroupRow, test} from './helpers/fixture';
import {parseCsv} from './helpers/csv';
import {applyFilters, nextPage, openGrid} from './helpers/customer-group';
import {lokiGrid, lokiRowIds, lokiSearch, lokiSort, lokiTotal} from './helpers/grid';

async function exportCsv(page: Page): Promise<{filename: string; rows: string[][]}> {
    let download;
    for (let attempt = 0; attempt < 3 && !download; attempt++) {
        await lokiGrid(page).locator('[data-role="export-toggle"]').press('Enter');
        const downloadPromise = page.waitForEvent('download', {timeout: 30_000}).catch(() => null);
        await lokiGrid(page).locator('[data-export="csv"]').press('Enter');
        download = await downloadPromise;
    }
    expect(download, 'CSV download should start').toBeTruthy();
    return {filename: download!.suggestedFilename(), rows: parseCsv(readFileSync(await download!.path(), 'utf8'))};
}

function cell(value: string): string {
    return /^[=+\-@]/.test(value) ? `'${value}` : value;
}

function record(group: GroupRow): string[] {
    return [group.id, cell(group.name), cell(group.taxClassName), '0', ''];
}

test.describe('Loki customer group CSV export', () => {
    test('exports all filtered rows across pages in the current sort order', async ({page, groupData}) => {
        const {marker, groups} = groupData;
        await openGrid(page);
        await lokiSearch(page, marker);
        await lokiSort(page, 'customer_group_code', 'DESC');
        await expect.poll(() => lokiTotal(page)).toBe(groups.length);

        const gridOrder = await lokiRowIds(page);
        expect(gridOrder).toHaveLength(20);
        await nextPage(page);
        gridOrder.push(...await lokiRowIds(page));
        expect(gridOrder).toHaveLength(groups.length);

        const {filename, rows} = await exportCsv(page);
        expect(filename).toBe('customer-groups.csv');
        expect(rows[0]).toEqual(['ID', 'Group Name', 'Tax Class Name', 'Customers', 'Excluded Websites']);
        const byId = new Map(groups.map(group => [group.id, group]));
        expect(rows.slice(1)).toEqual(gridOrder.map(id => record(byId.get(id)!)));
        for (const leading of ['=', '+', '-', '@']) {
            expect(rows.map(row => row[1])).toContain(`'${leading}${marker}-formula`);
        }
        expect(rows.map(row => row[1])).toContain(`${marker}, "quoted"`);
    });

    test('applies column filters together with the keyword', async ({page, groupData}) => {
        const {marker, groups, taxClasses} = groupData;
        const taxB = taxClasses.find(taxClass => taxClass.name.endsWith('-tax-b'))!;
        const expected = groups.filter(group => group.taxClassId === taxB.id);

        await openGrid(page);
        await lokiSearch(page, marker);
        await applyFilters(page, taxB.id);
        await expect.poll(() => lokiTotal(page)).toBe(expected.length);
        await lokiSort(page, 'customer_group_id', 'ASC');

        const {rows} = await exportCsv(page);
        expect(rows.slice(1)).toEqual(
            [...expected].sort((a, b) => Number(a.id) - Number(b.id)).map(record)
        );
    });
});
