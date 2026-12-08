import { expect, test, type Page } from '@playwright/test';

/**
 * Level 4 exercise types render and can be answered on the narrowest phone (and on every responsive project),
 * without horizontal overflow. Each one is opened from the library («Practicar»).
 */
const TYPES = [
    'case_study',
    'simulation',
    'diagram',
    'schedule_plan',
    'open_response',
] as const;

async function openFirst(page: Page, type: string): Promise<boolean> {
    await page.goto(`/library?type=${type}`);
    await page.waitForLoadState('networkidle');
    const practice = page.getByRole('button', { name: 'Practicar' }).first();
    if ((await practice.count()) === 0) {
        return false;
    }
    await practice.click();
    await expect(page).toHaveURL(/\/train\/sessions\//);
    await expect(page.locator('[data-test="exercise"]')).toBeVisible();

    return true;
}

for (const type of TYPES) {
    test(`Level 4 ${type} renders without overflow and can be answered`, async ({
        page,
    }) => {
        const found = await openFirst(page, type);
        test.skip(!found, `no published ${type} exercise in the bank`);

        const overflow = await page.evaluate(
            () =>
                document.documentElement.scrollWidth -
                document.documentElement.clientWidth,
        );
        expect(overflow).toBeLessThanOrEqual(1);
        // Focus mode: no bottom bar while answering.
        await expect(
            page.getByRole('navigation', { name: 'Navegación principal' }),
        ).toBeHidden();

        const ex = page.locator('[data-test="exercise"]');
        switch (type) {
            case 'simulation':
                await ex.locator('[data-test="simulation-run"]').click();
                await expect(
                    ex.getByText(/se cumple la condición/),
                ).toBeVisible();
                break;
            case 'open_response':
                await ex
                    .locator('textarea')
                    .fill(
                        'Respuesta de prueba con varias ideas explicadas paso a paso.',
                    );
                break;
            case 'case_study': {
                // Answer each step in turn (choice → first option, numeric → 1, text → a sentence).
                for (let i = 0; i < 6; i++) {
                    const step = ex.locator('[data-test^="case-step-"]').last();
                    const radio = step.locator('input[type="radio"]').first();
                    if (await radio.count()) {
                        await radio.check({ force: true });
                    } else if (await step.locator('input[inputmode]').count()) {
                        await step.locator('input[inputmode]').fill('1');
                    } else {
                        await step
                            .locator('textarea')
                            .fill('Una explicación breve.');
                    }
                    const next = step.getByRole('button', {
                        name: 'Siguiente paso',
                    });
                    if (!(await next.count())) break;
                    await next.click();
                }
                break;
            }
            case 'diagram': {
                const rotate = ex.getByRole('button', { name: /Girar/ });
                const place = ex.getByRole('button', {
                    name: /^Colocar en fila/,
                });
                const cells = ex.getByRole('button', {
                    name: /^Fila \d+, columna \d+$/,
                });
                const nodes = ex.locator('g[role="button"]');
                if (await rotate.count()) {
                    await place.first().click();
                } else if (await cells.count()) {
                    // Tap every free cell once: only adjacent ones extend the path.
                    for (const c of (await cells.all()).slice(0, 6)) {
                        await c.click();
                    }
                } else {
                    for (const n of (await nodes.all()).slice(1, 4)) {
                        await n.click();
                    }
                }
                break;
            }
            case 'schedule_plan':
                await expect(
                    ex.getByText(/Duración del plan|va antes de/),
                ).toBeVisible();
                break;
        }

        const submit = page.locator('[data-test="submit-answer"]');
        if (await submit.isEnabled()) {
            await submit.click();
            await expect(
                page.locator('[data-test="next-exercise"]'),
            ).toBeVisible();
        }
        const after = await page.evaluate(
            () =>
                document.documentElement.scrollWidth -
                document.documentElement.clientWidth,
        );
        expect(after).toBeLessThanOrEqual(1);
    });
}
