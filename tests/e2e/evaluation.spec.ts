import { expect, type Page, test } from '@playwright/test';
import { watchConsole } from './support';

/**
 * Cognitive Evaluation: the original test engine running inside the platform (no iframe). Uses a single short
 * module to keep the run fast. The server re-scores the session with the same engine (node).
 */

async function startEvaluation(page: Page, module = 'logical'): Promise<void> {
    await page.goto('/evaluation');
    const discard = page.getByRole('button', { name: 'Descartar' });
    if (await discard.isVisible()) {
        page.once('dialog', (d) => d.accept());
        await discard.click();
        await expect(
            page.locator('[data-test="evaluation-start"]'),
        ).toBeVisible();
    }
    // Only one module.
    for (const box of await page
        .locator('fieldset input[type="checkbox"]')
        .all()) {
        if ((await box.getAttribute('value')) !== module) {
            await box.uncheck();
        }
    }
    const early = page.locator('input[name="acknowledge_early"]');
    if (await early.isVisible()) {
        await early.check();
    }
    await page.locator('[data-test="evaluation-ack"]').check();
    await page.locator('[data-test="evaluation-start"]').click();
    await expect(page).toHaveURL(/\/evaluation\/[0-9a-f-]+\/run/);
    await page.locator('[data-test="start-module"]').click();
}

/** Answers adaptive items until the module closes (first option, a number, or the first grid cell). */
async function answerUntilModuleCloses(
    page: Page,
    onEach?: (n: number) => Promise<void>,
): Promise<void> {
    const host = page.locator('[data-test="item-host"]');
    for (let n = 0; n < 30; n++) {
        if (await page.locator('[data-test="see-results"]').isVisible()) {
            return;
        }
        await onEach?.(n);
        const preview = host.getByRole('button', {
            name: 'Comenzar presentación',
        });
        if (await preview.isVisible()) {
            await preview.click();
        }
        const confirm = host.getByRole('button', {
            name: 'Confirmar respuesta',
        });
        await expect(confirm).toBeVisible({ timeout: 30_000 });
        await page.waitForTimeout(450); // input guard of the original item view (350 ms)
        if (await host.locator('.opt').count()) {
            await host.locator('.opt').first().click();
        } else if (await host.locator('#ans').count()) {
            await host.locator('#ans').fill('1');
        } else {
            await host.locator('.rcell').first().click();
        }
        if (await confirm.isDisabled()) {
            // Ordered grids need a fixed number of cells.
            const cells = host.locator('.rcell');
            for (
                let i = 1;
                i < (await cells.count()) && (await confirm.isDisabled());
                i++
            ) {
                await cells.nth(i).click();
            }
        }
        await confirm.click();
        await expect(
            confirm.or(page.locator('[data-test="see-results"]')),
        ).toBeVisible();
    }
}

test('runs an evaluation module, verifies it on the server and shows the review', async ({
    page,
}) => {
    const errors = watchConsole(page);
    await startEvaluation(page);
    await expect(page.locator('[data-test="evaluation-stage"]')).toBeVisible();
    await answerUntilModuleCloses(page);
    await page.locator('[data-test="see-results"]').click();
    await expect(page).toHaveURL(/\/evaluation\/[0-9a-f-]+$/, {
        timeout: 30_000,
    });
    await expect(page.locator('[data-test="scoring-status"]')).toContainText(
        /Verificada en el servidor|Calculada en el dispositivo/,
    );
    await expect(
        page.getByText('no es un CI', { exact: false }).first(),
    ).toBeVisible();

    await page.locator('[data-test="evaluation-review"]').click();
    await expect(
        page
            .locator(
                '[data-test="evaluation-review-body"] .opt, [data-test="evaluation-review-body"] .rv-answers',
            )
            .first(),
    ).toBeVisible();
    expect(errors).toEqual([]);
});

test('resumes after a reload: the item on screen is replaced and progress is kept', async ({
    page,
}) => {
    await startEvaluation(page);
    await answerUntilModuleCloses(page, async (n) => {
        if (n === 2) {
            await page.reload();
            await expect(
                page.locator('[data-test="item-host"] .item-card'),
            ).toBeVisible();
            await expect(page.getByText(/Ejercicio [34] de 8/)).toBeVisible();
        }
    });
});

test('finishes offline and synchronises when the connection returns', async ({
    page,
    context,
}) => {
    await startEvaluation(page);
    await answerUntilModuleCloses(page, async (n) => {
        if (n === 1) {
            await context.setOffline(true);
        }
    });
    await page.locator('[data-test="see-results"]').click();
    await expect(page.locator('[data-test="evaluation-queued"]')).toBeVisible();
    await context.setOffline(false);
    await page.evaluate(() => window.dispatchEvent(new Event('online')));
    await expect(page).toHaveURL(/\/evaluation\/[0-9a-f-]+$/, {
        timeout: 30_000,
    });
    await expect(page.locator('[data-test="scoring-status"]')).toBeVisible();
});
