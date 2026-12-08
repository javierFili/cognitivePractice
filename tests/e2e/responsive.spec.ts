import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';

/**
 * Mobile-first checks on every device of the matrix (playwright.config.ts): no horizontal overflow on any main
 * page, the mobile navigation works, and no serious/critical axe violations (WCAG 2.1 A/AA).
 */
const PAGES = [
    '/dashboard',
    '/program',
    '/train',
    '/train/history',
    '/evaluation',
    '/progress',
    '/progress/decisions',
    '/library',
    '/notebook',
    '/reports',
    '/assessments',
    '/tutor',
    '/settings/profile',
    '/settings/appearance',
    '/settings/export',
];

async function horizontalOverflow(
    page: Page,
): Promise<{ px: number; culprits: string[] }> {
    return page.evaluate(() => {
        const width = document.documentElement.clientWidth;
        const culprits = [...document.querySelectorAll<HTMLElement>('body *')]
            .filter((el) => {
                const r = el.getBoundingClientRect();
                // Elements inside an intentional horizontal scroller (tables, code) are fine.
                let p = el.parentElement;
                while (p) {
                    const o = getComputedStyle(p).overflowX;
                    if (
                        o === 'auto' ||
                        o === 'scroll' ||
                        o === 'hidden' ||
                        o === 'clip'
                    ) {
                        return false;
                    }
                    p = p.parentElement;
                }

                return r.width > 0 && r.right > width + 1;
            })
            .slice(0, 5)
            .map(
                (el) =>
                    `${el.tagName.toLowerCase()}.${[...el.classList].slice(0, 3).join('.')}`,
            );

        return { px: document.documentElement.scrollWidth - width, culprits };
    });
}

test('main pages have no horizontal overflow', async ({ page }) => {
    for (const path of PAGES) {
        const response = await page.goto(path);
        expect(response?.status(), path).toBe(200);
        await page.waitForLoadState('networkidle');
        const { px, culprits } = await horizontalOverflow(page);
        expect(
            px,
            `${path} overflows by ${px}px: ${culprits.join(', ')}`,
        ).toBeLessThanOrEqual(1);
    }
});

test('main pages have no serious accessibility violations', async ({
    page,
}, info) => {
    // axe is slow: run it on one phone, one tablet and desktop.
    test.skip(
        !['mobile', 'ipad-mini', 'desktop-wide'].includes(info.project.name),
    );
    const all: string[] = [];
    for (const path of PAGES) {
        await page.goto(path);
        await page.waitForLoadState('networkidle');
        const results = await new AxeBuilder({ page })
            .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
            .disableRules(['color-contrast']) // theme colours are checked by design review; dynamic charts give false positives
            .analyze();
        const serious = results.violations
            .filter((v) => v.impact === 'serious' || v.impact === 'critical')
            .map(
                (v) =>
                    `${v.id}: ${v.nodes
                        .map((n) => n.target.join(' '))
                        .slice(0, 3)
                        .join(' | ')}`,
            );
        all.push(...serious.map((v) => `${path} → ${v}`));
    }
    expect(all).toEqual([]);
});

test('mobile navigation: bottom bar with Más sheet, and quick start', async ({
    page,
}, info) => {
    const phone = (page.viewportSize()?.width ?? 1000) < 768;
    await page.goto('/dashboard');
    const nav = page.getByRole('navigation', { name: 'Navegación principal' });
    if (!phone) {
        await expect(nav).toBeHidden();

        return;
    }
    await expect(nav).toBeVisible();
    for (const label of ['Inicio', 'Entrenar', 'Evaluar', 'Progreso', 'Más']) {
        await expect(nav.getByText(label, { exact: true })).toBeVisible();
    }
    await page.locator('[data-test="mobile-more"]').click();
    const sheet = page.getByRole('dialog', { name: 'Más secciones' });
    await expect(sheet).toBeVisible();
    await sheet.getByRole('link', { name: 'Biblioteca' }).click();
    await expect(page).toHaveURL(/\/library/);
    await expect(sheet).toBeHidden();

    await nav.getByText('Evaluar', { exact: true }).click();
    await expect(page).toHaveURL(/\/evaluation$/);

    await page.goto('/dashboard');
    const quick = page.locator('[data-test^="quick-start-"]');
    if ((await quick.count()) > 0) {
        await expect(quick).toHaveCount(4);
        for (const box of await quick.all()) {
            const b = await box.boundingBox();
            expect(b?.height ?? 0, info.project.name).toBeGreaterThanOrEqual(
                44,
            );
        }
    }
});
