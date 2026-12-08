import { expect, test } from '@playwright/test';
import { watchConsole } from './support';

const pages = [
    ['/dashboard', 'Inicio'],
    ['/program', 'programa'],
    ['/train', 'Entrenar'],
    ['/library', 'Biblioteca'],
    ['/progress', 'progreso'],
    ['/reports', 'Informes semanales'],
    ['/assessments', 'Revisiones del entrenamiento'],
    ['/evaluation', 'Evaluación Cognitiva'],
    ['/notebook', 'Cuaderno'],
    ['/tutor', 'Tutor'],
    ['/settings/export', 'Exportar mis datos'],
    ['/settings/ai-usage', 'IA'],
] as const;

test('every main page renders with no console errors or CSP violations', async ({
    page,
}) => {
    await page.goto('/dashboard');
    const errors = watchConsole(page);
    for (const [path, text] of pages) {
        const response = await page.goto(path);
        expect(response?.status(), path).toBe(200);
        await expect(
            page.getByText(text, { exact: false }).first(),
            path,
        ).toBeVisible();
    }
    expect(errors).toEqual([]);
});

test('security headers are present', async ({ page }) => {
    const response = await page.goto('/login');
    const headers = response!.headers();
    expect(headers['content-security-policy']).toContain("default-src 'self'");
    expect(headers['x-frame-options']).toBe('DENY');
    expect(headers['x-content-type-options']).toBe('nosniff');
});

test('the PWA manifest and service worker are served', async ({ request }) => {
    const manifest = await request.get('/manifest.webmanifest');
    expect(manifest.ok()).toBeTruthy();
    expect((await manifest.json()).name).toBe('COGNITIVE X');
    expect((await request.get('/sw.js')).ok()).toBeTruthy();
    expect((await request.get('/offline.html')).ok()).toBeTruthy();
});
