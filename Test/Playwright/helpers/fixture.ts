import {test as base, expect} from '@playwright/test';
import {randomUUID} from 'node:crypto';
import {existsSync} from 'node:fs';
import {adminLogin, magento, sql} from './admin';

type AdminFixture = {
    isolatedAdmin: {username: string; password: string};
    groupData: GroupData;
};

export type GroupRow = {id: string; name: string; taxClassId: string; taxClassName: string};
export type GroupData = {
    marker: string;
    groups: GroupRow[];
    taxClasses: {id: string; name: string}[];
    websites: {id: string; code: string; name: string}[];
    read: () => GroupRow[];
    readExclusions: () => {groupId: string; websiteId: string}[];
    addCustomers: (groupId: string, count: number) => string[];
    addManyCustomers: (groupId: string, count: number) => void;
    addBulkGroups: (count: number, taxClass: 'a' | 'b') => void;
    countCustomers: (groupId: string) => number;
    readCustomers: () => {email: string; groupId: string}[];
    seedFormulaTaxClass: () => {groupId: string; groupName: string; taxClassName: string};
    findGroups: (namePrefix: string) => {id: string; name: string; taxClassId: string}[];
};

function assertDisposable(): void {
    const disposable = process.env.LOKI_CUSTOMER_GROUP_DISPOSABLE === '1' || process.env.GITHUB_ACTIONS === 'true'
        || existsSync(`${process.env.MAGENTO_ROOT || '/tmp/magento'}/.hersir.seeded`);
    expect(disposable,
        'Run only against a disposable Hersir shop with LOKI_CUSTOMER_GROUP_DISPOSABLE=1 (or in Hersir or GitHub Actions)').toBe(true);
}

function rows(output: string): string[][] {
    return output.split('\n').filter(line => /^\d+\t/.test(line)).map(line => line.split('\t'));
}

function tabRows(output: string): string[][] {
    return output.split('\n').filter(line => /\t/.test(line) && !/^(email|customer_group_id)\t/.test(line)).map(line => line.split('\t'));
}

export const test = base.extend<AdminFixture>({
    isolatedAdmin: async ({}, use) => {
        assertDisposable();
        const username = `lokiqa${randomUUID().replace(/-/g, '').slice(0, 24)}`;
        const password = `Aa1!${randomUUID()}`;
        const script = 'vendor/loki/magento2-admin-customer-group/Test/Playwright/fixtures/admin.sh';
        try {
            magento('env', 'LOKI_CUSTOMER_GROUP_DISPOSABLE=1', 'bash', script, 'seed', username, password);
            await use({username, password});
        } finally {
            magento('env', 'LOKI_CUSTOMER_GROUP_DISPOSABLE=1', 'bash', script, 'cleanup', username);
        }
    },
    groupData: async ({}, use) => {
        assertDisposable();
        const marker = `lokiqa${randomUUID().replace(/-/g, '').slice(0, 12)}`;
        const script = 'vendor/loki/magento2-admin-customer-group/Test/Playwright/fixtures/groups.sh';
        const run = (action: string) => magento(
            'env', 'LOKI_CUSTOMER_GROUP_DISPOSABLE=1', 'bash', script, action, marker
        );
        const read = () => rows(run('query')).map(([id, name, taxClassId, taxClassName]) => ({
            id, name, taxClassId, taxClassName,
        }));
        const extras = (action: string, ...args: string[]) => magento(
            'env', 'LOKI_CUSTOMER_GROUP_DISPOSABLE=1', 'bash',
            'vendor/loki/magento2-admin-customer-group/Test/Playwright/fixtures/extras.sh', action, marker, ...args
        );
        const guestTaxClass = sql('SELECT tax_class_id FROM customer_group WHERE customer_group_id = 0').split('\n').pop()!.trim();
        try {
            run('seed');
            const groups = read();
            expect(groups).toHaveLength(31);
            const taxClasses = [...new Map(groups.map(group => [
                group.taxClassId, {id: group.taxClassId, name: group.taxClassName},
            ])).values()];
            expect(taxClasses).toHaveLength(2);
            const websites = rows(run('websites')).map(([id, code, name]) => ({id, code, name}));
            expect(websites.length).toBeGreaterThan(0);
            const readExclusions = () => rows(run('exclusions')).map(([groupId, websiteId]) => ({
                groupId, websiteId,
            }));
            const addCustomers = (groupId: string, count: number) => {
                extras('customers-seed', groupId, String(count));
                return Array.from({length: count}, (_, index) => `${marker}-g${groupId}-${index + 1}@example.invalid`);
            };
            const addManyCustomers = (groupId: string, count: number) => { extras('customers-seed-bulk', groupId, String(count)); };
            const addBulkGroups = (count: number, taxClass: 'a' | 'b') => { extras('groups-seed-bulk', String(count), taxClass); };
            const countCustomers = (groupId: string) => Number(sql(
                `SELECT COUNT(*) FROM customer_entity WHERE group_id = ${Number(groupId)} AND email LIKE '${marker}-%'`
            ).split('\n').pop()!.trim());
            const readCustomers = () => tabRows(extras('customers-query')).map(([email, groupId]) => ({email, groupId}));
            const seedFormulaTaxClass = () => {
                extras('formula-seed');
                const [groupId, groupName, taxClassName] = tabRows(extras('formula-query'))[0];
                return {groupId, groupName, taxClassName};
            };
            const findGroups = (namePrefix: string) => rows(extras('groups-by-name', namePrefix))
                .map(([id, name, taxClassId]) => ({id, name, taxClassId}));
            await use({
                marker, groups, taxClasses, websites, read, readExclusions,
                addCustomers, addManyCustomers, addBulkGroups, countCustomers, readCustomers, seedFormulaTaxClass, findGroups,
            });
        } finally {
            try {
                extras('cleanup-all');
            } finally {
                try {
                    if (/^\d+$/.test(guestTaxClass)) {
                        sql(`UPDATE customer_group SET tax_class_id = ${guestTaxClass} WHERE customer_group_id = 0`);
                    }
                } finally {
                    run('cleanup');
                }
            }
        }
    },
    page: async ({page, isolatedAdmin}, use) => {
        await adminLogin(page, isolatedAdmin);
        await use(page);
    },
});

export {expect} from '@playwright/test';
