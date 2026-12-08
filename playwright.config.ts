import { defineConfig, devices } from '@playwright/test';

/**
 * End-to-end tests against a real Laravel server and a dedicated MySQL database (cognitive_x_e2e).
 * Requires a production build (`npm run build`) and no running Vite dev server (public/hot absent).
 * Run: npm run test:e2e
 */
export const STORAGE_STATE = 'test-results/.auth/learner.json';
const PORT = Number(process.env.E2E_PORT ?? 8123);
export const E2E_ENV = {
    APP_ENV: 'local',
    APP_DEBUG: 'false',
    APP_URL: `http://127.0.0.1:${PORT}`,
    DB_DATABASE: process.env.E2E_DB_DATABASE ?? 'cognitive_x_e2e',
    MAIL_MAILER: 'array',
    AI_ENABLED: 'false',
    SESSION_DRIVER: 'database',
    CACHE_STORE: 'database',
    QUEUE_CONNECTION: 'sync',
};

/**
 * Device matrix. iPhone 14 runs on real WebKit only with E2E_WEBKIT=1 (WebKit needs system libraries:
 * `sudo npx playwright install-deps webkit`); otherwise its viewport, touch and user agent run on Chromium.
 */
const chromiumPhone = (width: number, height: number) => ({
    ...devices['Pixel 7'],
    viewport: { width, height },
});
const RESPONSIVE: [string, Record<string, unknown>][] = [
    ['mobile', devices['Pixel 7']],
    ['w360', chromiumPhone(360, 780)],
    ['w320', chromiumPhone(320, 640)],
    [
        'iphone14',
        process.env.E2E_WEBKIT
            ? devices['iPhone 14']
            : {
                  ...devices['iPhone 14'],
                  browserName: 'chromium',
                  defaultBrowserType: 'chromium',
              },
    ],
    [
        'ipad-mini',
        {
            ...devices['iPad Mini'],
            browserName: 'chromium',
            defaultBrowserType: 'chromium',
        },
    ],
    [
        'desktop-wide',
        {
            ...devices['Desktop Chrome'],
            viewport: { width: 1440, height: 900 },
        },
    ],
];

export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: false,
    workers: 1,
    retries: process.env.CI ? 1 : 0,
    timeout: 60_000,
    reporter: [['list']],
    globalSetup: './tests/e2e/global-setup.ts',
    use: {
        baseURL: `http://127.0.0.1:${PORT}`,
        locale: 'es-ES',
        timezoneId: 'Europe/Madrid',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    projects: [
        // Logs in once and stores the session (the login route is rate limited to 5 requests per minute).
        { name: 'setup', testMatch: /auth\.setup\.ts/ },
        {
            name: 'desktop',
            use: { ...devices['Desktop Chrome'], storageState: STORAGE_STATE },
            testIgnore: /(mobile|responsive|level4)\.spec\.ts/,
            dependencies: ['setup'],
        },
        // Responsive matrix (mobile-first): every page without horizontal overflow, plus axe checks.
        ...RESPONSIVE.map(([name, device]) => ({
            name,
            use: { ...device, storageState: STORAGE_STATE },
            testMatch: /(mobile|responsive|level4)\.spec\.ts/,
            dependencies: ['setup'],
        })),
    ],
    webServer: {
        // Laravel's router script resolves files from the working directory, so the server runs inside public/.
        command: `php -S 127.0.0.1:${PORT} ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`,
        cwd: 'public',
        url: `http://127.0.0.1:${PORT}/up`,
        reuseExistingServer: false,
        env: E2E_ENV,
        timeout: 30_000,
        stdout: 'ignore',
        stderr: 'pipe',
    },
});
