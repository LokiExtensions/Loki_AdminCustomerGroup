import {expect, test} from './helpers/fixture';
import {formKey, keyedUrl} from './helpers/admin';
import {dialogControl, groupRow, openGrid} from './helpers/customer-group';
import {lokiGrid, lokiSearch} from './helpers/grid';

test.use({actionTimeout: 20_000});

test.describe('Loki customer group requests need a valid form key', () => {
    test('POST endpoints with a missing or wrong form key change nothing', async ({page, groupData}) => {
        const [group, other] = groupData.groups;
        groupData.addCustomers(group.id, 2);
        const before = groupData.read();
        const customers = groupData.readCustomers();

        await openGrid(page);
        await lokiSearch(page, group.name);
        const row = groupRow(page, group.id);
        const urls = {
            duplicate: await row.locator('a[data-url*="/duplicate/"]').getAttribute('data-url'),
            delete: await row.locator('a[data-url*="/delete/"]').getAttribute('data-url'),
            inlineEdit: await page.evaluate(
                () => (document.querySelector('.loki-grid') as unknown as {_x_dataStack: {inlineEditSaveUrl: string}[]})._x_dataStack[0].inlineEditSaveUrl
            ),
            massDelete: await lokiGrid(page).locator('button[data-url*="/massDelete/"]').getAttribute('data-url'),
            massTaxClass: await lokiGrid(page).locator('button[data-url*="/massTaxClass/"]').first().getAttribute('data-url'),
            export: await lokiGrid(page).locator('[data-export="csv"]').getAttribute('data-url'),
        };
        for (const [name, url] of Object.entries(urls)) {
            expect(url, name).toMatch(/\/key\/[0-9a-f]{64}\//);
        }

        const bodies: Record<string, Record<string, string>> = {
            duplicate: {id: group.id},
            delete: {id: group.id},
            inlineEdit: {isAjax: 'true', [`items[${group.id}][customer_group_code]`]: 'hijacked'},
            massDelete: {'selected[]': group.id},
            massTaxClass: {'selected[]': group.id},
            export: {},
        };
        for (const [name, url] of Object.entries(urls)) {
            for (const variant of [{}, {form_key: 'wrongformkey0000'}, {form_key: ''}]) {
                const response = await page.request.post(url!, {form: {...variant, ...bodies[name]}, maxRedirects: 0});
                const text = await response.text();
                const label = `${name} ${JSON.stringify(variant)}`;
                expect(response.status(), label).toBe(302);
                expect(response.headers()['content-type'] ?? '', label).not.toContain('csv');
                expect(text, label).not.toContain('"error":false');
            }
        }
        expect(groupData.read()).toEqual(before);
        expect(groupData.readCustomers()).toEqual(customers);
        expect(groupData.findGroups('Copy of ').filter(copy => copy.name.includes(group.name))).toEqual([]);
        expect(groupData.read().find(item => item.id === other.id)).toEqual(before.find(item => item.id === other.id));

        const control = await page.request.post(urls.export!, {form: {form_key: await formKey(page)}, maxRedirects: 0});
        expect(control.status()).toBe(200);
        expect(control.headers()['content-type']).toContain('csv');
    });

    test('an expired form key in the page is refused by the duplicate action and the inline editor', async ({page, groupData}) => {
        const [group] = groupData.groups;
        const before = groupData.read();

        await openGrid(page);
        await lokiSearch(page, group.name);
        const dialogs = dialogControl(page);
        dialogs.accept = true;
        await page.evaluate(() => {
            (window as unknown as {FORM_KEY: string}).FORM_KEY = 'expiredformkey00';
        });

        await groupRow(page, group.id).getByRole('link', {name: 'Duplicate', exact: true}).click();
        await expect(page).not.toHaveURL(/\/loki_customer_group\//);
        await expect(page.getByRole('heading', {name: 'Dashboard', exact: true})).toBeVisible();
        expect(groupData.read()).toEqual(before);
        expect(groupData.findGroups('Copy of ').filter(copy => copy.name.includes(group.name))).toEqual([]);

        await openGrid(page);
        await lokiSearch(page, group.name);
        await page.evaluate(() => {
            (window as unknown as {FORM_KEY: string}).FORM_KEY = 'expiredformkey00';
        });
        const trigger = groupRow(page, group.id).getByRole('button', {name: 'Edit Group', exact: true});
        await trigger.click();
        const field = groupRow(page, group.id).locator(`[id="loki-inline-edit-customer_group_code-${group.id}"]`);
        await field.fill(`${groupData.marker}-nope`);
        await groupRow(page, group.id).getByRole('button', {name: 'Save', exact: true}).click();
        await expect.poll(() => dialogs.messages.length).toBe(1);
        test.info().annotations.push({type: 'known-limitation', description: `FINDINGS S5: raw alert "${dialogs.messages[0]}"`});
        expect(groupData.read()).toEqual(before);
    });

    test('a keyed GET of the grid works for the generated secret key', async ({page}) => {
        await openGrid(page);
        const response = await page.request.get(await keyedUrl(page, 'loki_customer_group/index/index'), {maxRedirects: 0});
        expect(response.status()).toBe(200);
        expect(await response.text()).toContain('loki-customer-group-grid');
    });
});
