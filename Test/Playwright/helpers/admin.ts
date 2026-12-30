import {expect, Page} from '@playwright/test';
import {execFileSync} from 'node:child_process';
import {randomUUID} from 'node:crypto';

export const adminPath = process.env.MAGENTO_BACKEND_FRONTNAME || process.env.ADMIN_PATH || 'admin';

export async function adminLogin(
    page: Page,
    credentials: {username: string; password: string},
    options: {dashboard: boolean} = {dashboard: true}
): Promise<void> {
    const {username, password} = credentials;
    await page.goto(`/${adminPath}/`);
    await page.locator('input[name="login[username]"]').fill(username);
    await page.locator('input[name="login[password]"]').fill(password);
    await page.getByRole('button', {name: /sign in/i}).click();
    if (options.dashboard) {
        await expect(page.getByRole('heading', {name: 'Dashboard', exact: true})).toBeVisible({timeout: 60_000});
        return;
    }
    await expect(page.locator('input[name="login[username]"]')).toHaveCount(0, {timeout: 60_000});
    await page.waitForLoadState('load');
}

export function magento(...args: string[]): string {
    const root = process.env.MAGENTO_ROOT || '/tmp/magento';
    const phpContainer = process.env.PHP_CONTAINER;
    return (phpContainer
        ? execFileSync('docker', ['exec', '-w', root, phpContainer, ...args], {encoding: 'utf8'})
        : execFileSync(args[0], args.slice(1), {cwd: root, encoding: 'utf8'})
    ).trimEnd();
}

export function sql(query: string): string {
    return magento('magerun2', '--skip-root-check', '--no-interaction', 'db:query', query);
}

export async function gotoMenuLink(page: Page, routePart: string): Promise<void> {
    const href = await page.locator(`a[href*="/${routePart}"]`).first().getAttribute('href');
    expect(href).toBeTruthy();
    await page.goto(href!);
}

export type LimitedPermission = 'view' | 'save' | 'delete' | 'customers' | 'components';

export function seedLimitedAdmin(permissions: LimitedPermission[], withComponents = true): {
    username: string;
    password: string;
    cleanup: () => void;
} {
    const username = `lokiqa${randomUUID().replace(/-/g, '').slice(0, 24)}`;
    const password = `Aa1!${randomUUID()}`;
    const script = 'vendor/loki/magento2-admin-customer-group/Test/Playwright/fixtures/limited-admin.sh';
    const run = (...args: string[]) => magento('env', 'LOKI_CUSTOMER_GROUP_DISPOSABLE=1', 'bash', script, ...args);
    run('seed', username, password, [...permissions, ...(withComponents ? ['components'] : [])].join(','));
    return {username, password, cleanup: () => { run('cleanup', username); }};
}

export function unkeyedUrl(path: string): string {
    return `/${adminPath}/${path}/key/${'0'.repeat(64)}/`;
}

export async function keyedUrl(page: Page, path: string): Promise<string> {
    const key = await formKey(page);
    const route = path.split('/').slice(0, 3).join('/');
    const output = magento(
        'env', 'LOKI_CUSTOMER_GROUP_DISPOSABLE=1', 'php',
        'vendor/loki/magento2-admin-customer-group/Test/Playwright/fixtures/secret-key.php', key, route
    );
    const hash = output.split('\n').map(line => line.split('\t')).find(([name]) => name === route)?.[1];
    expect(hash, 'secret key for ' + route).toMatch(/^[0-9a-f]{64}$/);
    return `/${adminPath}/${path}/key/${hash}/`;
}

export async function formKey(page: Page): Promise<string> {
    return page.evaluate(() => (window as unknown as {FORM_KEY: string}).FORM_KEY);
}
