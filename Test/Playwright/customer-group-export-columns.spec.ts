import {expect, test} from './helpers/fixture';
import {excludeWebsites, exportCsv, openGrid, setFilters} from './helpers/customer-group';
import {lokiSearch, lokiTotal} from './helpers/grid';

test.use({actionTimeout: 20_000});

const HEADER = ['ID', 'Group Name', 'Tax Class Name', 'Customers', 'Excluded Websites'];

test.describe('Loki customer group CSV export columns', () => {
    test('exports the customer count and the excluded website names', async ({page, groupData}) => {
        const [first, second, third] = groupData.groups;
        const website = groupData.websites[0];
        excludeWebsites([first.id, second.id], website.id);
        groupData.addCustomers(first.id, 2);
        groupData.addCustomers(third.id, 1);

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        const {rows} = await exportCsv(page);

        expect(rows[0]).toEqual(HEADER);
        expect(rows).toHaveLength(groupData.groups.length + 1);
        const byId = new Map(rows.slice(1).map(row => [row[0], row]));
        expect(byId.get(first.id)).toEqual([first.id, first.name, first.taxClassName, '2', website.name]);
        expect(byId.get(second.id)).toEqual([second.id, second.name, second.taxClassName, '0', website.name]);
        expect(byId.get(third.id)).toEqual([third.id, third.name, third.taxClassName, '1', '']);
    });

    test('exports only the rows of the website filter and the keyword', async ({page, groupData}) => {
        const [first, second, third, fourth] = groupData.groups;
        const website = groupData.websites[0];
        excludeWebsites([first.id, second.id, third.id, fourth.id], website.id);
        groupData.addCustomers(second.id, 2);

        await openGrid(page);
        await lokiSearch(page, `${groupData.marker}-0`);
        await setFilters(page, {website: website.name});
        await expect.poll(() => lokiTotal(page)).toBe(4);
        await lokiSearch(page, `${groupData.marker}-02`);
        await expect.poll(() => lokiTotal(page)).toBe(1);
        const {rows} = await exportCsv(page);

        expect(rows).toEqual([HEADER, [second.id, second.name, second.taxClassName, '2', website.name]]);
    });

    test('exports only the rows of the customer count filter', async ({page, groupData}) => {
        const [first, second, third] = groupData.groups;
        groupData.addCustomers(second.id, 2);
        groupData.addCustomers(third.id, 1);

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        await setFilters(page, {countFrom: '2'});
        await expect.poll(() => lokiTotal(page)).toBe(1);
        const {rows} = await exportCsv(page);

        expect(rows).toEqual([HEADER, [second.id, second.name, second.taxClassName, '2', '']]);
        expect(rows.map(row => row[0])).not.toContain(first.id);
    });

    test('neutralises a tax class name that looks like a spreadsheet formula', async ({page, groupData}) => {
        const formula = groupData.seedFormulaTaxClass();
        expect(formula.taxClassName).toMatch(/^=HYPERLINK\(/);

        await openGrid(page);
        await lokiSearch(page, groupData.marker);
        const {rows} = await exportCsv(page);

        const row = rows.find(candidate => candidate[0] === formula.groupId);
        expect(row).toEqual([formula.groupId, formula.groupName, `'${formula.taxClassName}`, '0', '']);
        expect(rows.filter(candidate => candidate[2].startsWith('='))).toEqual([]);
    });
});
