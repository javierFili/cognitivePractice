import { expect, test } from '@playwright/test';
import { E2E_USER, login, watchConsole } from './support';

// These tests start logged out.
test.use({ storageState: { cookies: [], origins: [] } });

test('guests are redirected to the login page', async ({ page }) => {
    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/login/);
});

test('wrong credentials show a Spanish error', async ({ page }) => {
    await page.goto('/login');
    await page
        .getByRole('textbox', { name: 'Correo electrónico' })
        .fill(E2E_USER.email);
    await page
        .getByRole('textbox', { name: 'Contraseña' })
        .fill('incorrecta-123456');
    await page.locator('[data-test="login-button"]').click();
    await expect(
        page.getByText(
            'Estas credenciales no coinciden con nuestros registros.',
        ),
    ).toBeVisible();
});

test('a learner logs in and lands on the dashboard without console errors', async ({
    page,
}) => {
    const errors = watchConsole(page);
    await login(page);
    await expect(page.getByRole('heading', { level: 1 }).first()).toBeVisible();
    expect(errors).toEqual([]);
});
