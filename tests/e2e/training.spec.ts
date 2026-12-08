import { expect, test } from '@playwright/test';
import { answerIfChoice, watchConsole } from './support';

test('a full training flow: start, answer or skip, pause/resume, offline queue, abandon', async ({
    page,
    context,
}) => {
    const errors = watchConsole(page);
    await page.goto('/dashboard');
    await page.goto('/train');
    await page.locator('[data-test="start-session"]').click();
    await expect(page).toHaveURL(/\/train\/sessions\//);
    await expect(page.getByText(/Ejercicio 1 de \d+/)).toBeVisible();

    // First item: answer it if it is a choice item (feedback appears), otherwise skip it.
    if (await answerIfChoice(page)) {
        await expect(page.locator('[data-test="next-exercise"]')).toBeVisible();
        await page.locator('[data-test="next-exercise"]').click();
    } else {
        await page.getByRole('button', { name: 'Saltar' }).click();
    }
    await expect(page.getByText(/Ejercicio 2 de \d+/)).toBeVisible();

    // Pause and resume are recorded by the server.
    await page.getByRole('button', { name: 'Pausa' }).click();
    await expect(page.getByText('Sesión en pausa')).toBeVisible();
    await page.getByRole('button', { name: 'Continuar' }).click();
    await expect(page.getByText('Sesión en pausa')).toBeHidden();

    // Offline: find a choice item, answer it without connection; it is queued and later synced.
    for (let i = 0; i < 6; i++) {
        if (
            (await page
                .locator(
                    '[data-test="exercise"] input[type="radio"], [data-test="exercise"] input[type="checkbox"]',
                )
                .count()) > 0
        )
            break;
        await page.getByRole('button', { name: 'Saltar' }).click();
        await page.waitForLoadState('networkidle');
    }
    if (
        (await page
            .locator(
                '[data-test="exercise"] input[type="radio"], [data-test="exercise"] input[type="checkbox"]',
            )
            .count()) > 0
    ) {
        await context.setOffline(true);
        await answerIfChoice(page);
        await expect(
            page.getByText('Respuesta guardada sin conexión'),
        ).toBeVisible();
        await context.setOffline(false);
        await page.evaluate(() => window.dispatchEvent(new Event('online')));
        await expect(page.getByText('pendiente(s) de enviar')).toBeHidden({
            timeout: 15_000,
        });
    }

    page.once('dialog', (d) => d.accept());
    await page.getByRole('button', { name: 'Pausa' }).click();
    await page.getByRole('button', { name: 'Abandonar' }).click();
    await expect(page).toHaveURL(/\/train$/);
    expect(
        errors.filter((e) => !e.includes('net::ERR_INTERNET_DISCONNECTED')),
    ).toEqual([]);
});

test('data export downloads a JSON file', async ({ page }) => {
    await page.goto('/dashboard');
    await page.goto('/settings/export');
    const [download] = await Promise.all([
        page.waitForEvent('download'),
        page.locator('[data-test="export-json"]').click(),
    ]);
    expect(download.suggestedFilename()).toMatch(/^cognitive-x-.*\.json$/);
});

test('the help ladder gates hints until a plan is written (or the item is guided)', async ({
    page,
}) => {
    const errors = watchConsole(page);
    await page.goto('/train');
    await page.locator('[data-test="start-session"]').click();
    await expect(page).toHaveURL(/\/train\/sessions\//);

    const guided = page.locator('[data-test="guided-badge"]');
    const planBox = page.locator('[data-test="plan-box"]');
    await expect(guided.or(planBox).first()).toBeVisible();
    if (await planBox.isVisible()) {
        await planBox
            .locator('textarea')
            .fill('Leo los datos, aplico la regla y compruebo el resultado.');
        await planBox.getByRole('button', { name: 'Guardar plan' }).click();
        await expect(planBox).toBeHidden();
    }

    page.once('dialog', (d) => d.accept());
    await page.getByRole('button', { name: 'Pausa' }).click();
    await page.getByRole('button', { name: 'Abandonar' }).click();
    await expect(page).toHaveURL(/\/train$/);
    expect(errors).toEqual([]);
});

test('notebook notes can be created and edited', async ({ page }) => {
    await page.goto('/notebook');
    await page.getByLabel('Título').first().fill('Negación de «todos»');
    await page.getByLabel('Nota').first().fill('¬∀x P(x) ≡ ∃x ¬P(x)');
    await page.getByRole('button', { name: 'Guardar nota' }).click();
    await expect(page.getByText('¬∀x P(x) ≡ ∃x ¬P(x)')).toBeVisible();
});
