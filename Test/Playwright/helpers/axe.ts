import AxeBuilder from '@axe-core/playwright';
import {Page} from '@playwright/test';

export const WCAG_TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

export type Violation = {id: string; impact: string | null | undefined; nodes: string[]};

export async function axeViolations(page: Page, scope: string): Promise<Violation[]> {
    const results = await new AxeBuilder({page}).include(scope).withTags(WCAG_TAGS).analyze();
    return results.violations.map(violation => ({
        id: violation.id,
        impact: violation.impact,
        nodes: violation.nodes.map(node => node.target.join(' ')).slice(0, 5),
    }));
}

export const KNOWN_SHARED_DEFECTS = ['color-contrast', 'target-size'];

export function withoutContrast(violations: Violation[]): Violation[] {
    return violations.filter(violation => !KNOWN_SHARED_DEFECTS.includes(violation.id));
}

export function onlyTargetSize(violations: Violation[]): Violation[] {
    return violations.filter(violation => violation.id === 'target-size');
}

export function onlyContrast(violations: Violation[]): Violation[] {
    return violations.filter(violation => violation.id === 'color-contrast');
}
