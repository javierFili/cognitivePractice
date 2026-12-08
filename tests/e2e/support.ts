import { expect, type Page } from '@playwright/test';

export const E2E_USER = {
    name: 'E2E Learner',
    email: 'e2e-learner@example.test',
    password: 'E2e-Learner-Pass-2026',
};

export async function login(page: Page): Promise<void> {
    await page.goto('/login');
    await page
        .getByRole('textbox', { name: 'Correo electrónico' })
        .fill(E2E_USER.email);
    await page
        .getByRole('textbox', { name: 'Contraseña' })
        .fill(E2E_USER.password);
    await page.locator('[data-test="login-button"]').click();
    await expect(page).toHaveURL(/\/dashboard/);
}

/** Collects console errors and CSP violations so specs can assert the page ran cleanly. */
export function watchConsole(page: Page): string[] {
    const errors: string[] = [];
    page.on('console', (msg) => {
        if (msg.type() === 'error') errors.push(msg.text());
    });
    page.on('pageerror', (err) => errors.push(err.message));

    return errors;
}

/** Answers the current exercise when it is a choice/true-false item; returns false if it needs typed input. */
export async function answerIfChoice(page: Page): Promise<boolean> {
    const option = page
        .locator(
            '[data-test="exercise"] input[type="radio"], [data-test="exercise"] input[type="checkbox"]',
        )
        .first();
    if ((await option.count()) === 0) return false;
    await option.check({ force: true });
    const submit = page.locator('[data-test="submit-answer"]');
    if (await submit.isDisabled()) return false;
    await submit.click();

    return true;
}
