import {expect, Locator, Page} from '@playwright/test';
import {readFileSync} from 'node:fs';
import {parseCsv} from './csv';
import {gotoMenuLink, sql} from './admin';
import {lokiGrid, lokiSearch, lokiUpdate, waitForLokiForm, waitForLokiGrid} from './grid';

export async function openGrid(page: Page): Promise<void> {
    await gotoMenuLink(page, 'loki_customer_group/index/index/');
    await waitForLokiGrid(page);
}

export function groupRow(page: Page, id: string): Locator {
    return lokiGrid(page).locator(`tr[data-item-id="${id}"]`);
}

export async function openGroup(page: Page, id: string, name: string): Promise<void> {
    await openGrid(page);
    await lokiSearch(page, name);
    await groupRow(page, id).getByRole('link', {name: 'Edit', exact: true}).click();
    await waitForLokiForm(page);
}

export async function saveGroup(page: Page): Promise<void> {
    await page.getByRole('button', {name: 'Save Customer Group', exact: true}).click();
    await expect(page).toHaveURL(/\/loki_customer_group\/index\/index\//);
    await waitForLokiGrid(page);
}

export async function setPageSize(page: Page, size: number): Promise<void> {
    await lokiGrid(page).getByRole('button', {name: 'per page Select', exact: true}).click();
    await lokiUpdate(page, () => lokiGrid(page).getByRole('button', {name: new RegExp(`^\\W*${size}$`)}).click());
    await expect(lokiGrid(page).getByRole('textbox', {name: 'per page', exact: true})).toHaveValue(String(size));
}

export async function applyFilters(page: Page, taxClassId: string, groupName?: string): Promise<void> {
    await lokiGrid(page).getByRole('button', {name: /Filters/}).click();
    await lokiGrid(page).getByRole('combobox', {name: 'Tax Class', exact: true}).selectOption(taxClassId);
    if (groupName !== undefined) {
        await lokiGrid(page).getByRole('textbox', {name: 'Group', exact: true}).fill(groupName);
    }
    await lokiUpdate(page, () => lokiGrid(page).getByRole('button', {name: 'Apply Filters', exact: true}).click());
}

export function watchPosts(page: Page, routePart: string): string[] {
    const posts: string[] = [];
    page.on('request', request => {
        if (request.method() === 'POST' && request.url().includes(routePart)) {
            posts.push(request.url());
        }
    });
    return posts;
}

export async function openNewGroup(page: Page): Promise<void> {
    await openGrid(page);
    await lokiGrid(page).getByRole('button', {name: 'Add New Customer Group', exact: true}).click();
    await expect(page).toHaveURL(/\/loki_customer_group\/index\/edit\//);
    await waitForLokiForm(page);
}

export function nameField(page: Page): Locator {
    return page.getByRole('textbox', {name: /Group Name/});
}

export function taxField(page: Page): Locator {
    return page.getByRole('combobox', {name: 'Tax Class', exact: true});
}

export function exclusionsField(page: Page): Locator {
    return page.getByRole('listbox', {name: 'Excluded Website(s)', exact: true});
}

export async function fillName(page: Page, name: string): Promise<void> {
    await nameField(page).fill(name);
    await nameField(page).blur();
}

export async function nextPage(page: Page): Promise<void> {
    await lokiUpdate(page, () => lokiGrid(page).getByTitle('Next Page').click());
}

export const COLUMNS = {id: 1, name: 2, tax: 3, customers: 4, websites: 5, actions: 6} as const;

export function cell(page: Page, id: string, column: keyof typeof COLUMNS): Locator {
    return groupRow(page, id).locator('td').nth(COLUMNS[column]);
}

export function rowCheckbox(page: Page, id: string): Locator {
    return lokiGrid(page).getByRole('checkbox', {name: new RegExp(`Select record ${id}$`)});
}

export async function selectRows(page: Page, ids: string[]): Promise<void> {
    for (const id of ids) {
        await rowCheckbox(page, id).check();
    }
}

export async function openBulkMenu(page: Page): Promise<void> {
    const toggle = lokiGrid(page).getByRole('button', {name: 'Bulk actions', exact: true});
    if (await toggle.getAttribute('aria-expanded') !== 'true') {
        await toggle.click();
    }
    await expect(toggle).toHaveAttribute('aria-expanded', 'true');
}

export function bulkMenu(page: Page): Locator {
    return lokiGrid(page).locator('[data-role="mass-actions"]');
}

export async function chooseBulkAction(page: Page, label: string, parent?: string): Promise<void> {
    await openBulkMenu(page);
    if (parent) {
        await bulkMenu(page).getByRole('button', {name: parent}).click();
    }
    await bulkMenu(page).getByRole('button', {name: label}).click();
}

export async function selectAllAcrossPages(page: Page): Promise<void> {
    await lokiGrid(page).getByRole('button', {name: 'Selection options', exact: true}).click();
    await lokiGrid(page).getByRole('button', {name: 'Select All', exact: true}).click();
}

export function answerDialogs(page: Page, accept: boolean): string[] {
    const messages: string[] = [];
    page.on('dialog', async dialog => {
        messages.push(dialog.message());
        await (accept ? dialog.accept() : dialog.dismiss());
    });
    return messages;
}

export function anyMessage(page: Page, text: string | RegExp): Locator {
    return page.getByText(text).filter({visible: true}).first();
}

export async function exportCsv(page: Page): Promise<{filename: string; rows: string[][]}> {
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

export async function setFilters(page: Page, filters: {
    website?: string; countFrom?: string; countTo?: string; taxClassId?: string; name?: string;
}): Promise<void> {
    const grid = lokiGrid(page);
    if (await grid.getByRole('button', {name: 'Apply Filters', exact: true}).isHidden()) {
        await grid.getByRole('button', {name: /Filters/}).click();
    }
    if (filters.website !== undefined) {
        await grid.getByRole('combobox', {name: 'Excluded Website(s)', exact: true}).selectOption({label: filters.website});
    }
    if (filters.countFrom !== undefined) {
        await grid.getByLabel('From Customers').fill(filters.countFrom);
        await grid.getByLabel('From Customers').blur();
    }
    if (filters.countTo !== undefined) {
        await grid.getByLabel('To Customers').fill(filters.countTo);
        await grid.getByLabel('To Customers').blur();
    }
    if (filters.taxClassId !== undefined) {
        await grid.getByRole('combobox', {name: 'Tax Class', exact: true}).selectOption(filters.taxClassId);
    }
    if (filters.name !== undefined) {
        await grid.getByRole('textbox', {name: 'Group', exact: true}).fill(filters.name);
        await grid.getByRole('textbox', {name: 'Group', exact: true}).blur();
    }
    await lokiUpdate(page, () => grid.getByRole('button', {name: 'Apply Filters', exact: true}).click());
}

export function excludeWebsites(groupIds: string[], websiteId: string): void {
    sql('INSERT INTO customer_group_excluded_website (customer_group_id, website_id) VALUES '
        + groupIds.map(id => `(${Number(id)}, ${Number(websiteId)})`).join(','));
}

export function dialogControl(page: Page): {messages: string[]; accept: boolean} {
    const control = {messages: [] as string[], accept: false};
    page.on('dialog', async dialog => {
        control.messages.push(dialog.message());
        await (control.accept ? dialog.accept() : dialog.dismiss());
    });
    return control;
}

export async function deselectAllRows(page: Page): Promise<void> {
    await lokiGrid(page).getByRole('button', {name: 'Selection options', exact: true}).click();
    await lokiGrid(page).getByRole('button', {name: 'Deselect All', exact: true}).click();
}

export function inlineEditor(page: Page, id: string, column: 'name' | 'tax'): {
    cell: Locator; trigger: Locator; field: Locator; save: Locator; cancel: Locator;
} {
    const target = cell(page, id, column);
    const fieldId = column === 'name' ? `loki-inline-edit-customer_group_code-${id}` : `loki-inline-edit-tax_class_id-${id}`;
    return {
        cell: target,
        trigger: target.getByRole('button', {name: column === 'name' ? 'Edit Group' : 'Edit Tax Class', exact: true}),
        field: target.locator(`[id="${fieldId}"]`),
        save: target.getByRole('button', {name: 'Save', exact: true}),
        cancel: target.getByRole('button', {name: 'Cancel', exact: true}),
    };
}
