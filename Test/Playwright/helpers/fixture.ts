import {test as base, expect} from '@playwright/test';
import {randomUUID} from 'node:crypto';
import {existsSync} from 'node:fs';
import {adminLogin, magento} from './admin';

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
            await use({marker, groups, taxClasses, websites, read, readExclusions});
        } finally {
            run('cleanup');
        }
    },
    page: async ({page, isolatedAdmin}, use) => {
        await adminLogin(page, isolatedAdmin);
        await use(page);
    },
});

export {expect} from '@playwright/test';
