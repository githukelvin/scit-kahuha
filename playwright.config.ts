import { defineConfig, devices } from '@playwright/test';

/**
 * Playwright E2E configuration — the SCIT RMS golden path.
 *
 * Run with:
 *   composer dev                  # in one terminal (artisan serve + vite + queue:listen)
 *   npm run test:e2e              # in another
 *
 * Or let Playwright start the dev server itself (slower first run):
 *   npm run test:e2e              # the webServer block below boots artisan + vite
 */
export default defineConfig({
    testDir: './tests/e2e',
    timeout: 60_000,
    fullyParallel: false, // serial — we share a real DB
    workers: 1,
    retries: 0,
    reporter: [['list'], ['html', { outputFolder: 'tests/e2e-report', open: 'never' }]],

    use: {
        baseURL: 'http://127.0.0.1:8088',
        trace: 'on-first-retry',
        screenshot: 'only-on-failure',
        video: 'retain-on-failure',
    },

    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'] },
        },
    ],

    webServer: [
        {
            command: 'php artisan serve --host=127.0.0.1 --port=8088',
            url: 'http://127.0.0.1:8088/up',
            reuseExistingServer: true,
            timeout: 60_000,
        },
        {
            command: 'npm run dev',
            url: 'http://127.0.0.1:5173/@vite/client',
            reuseExistingServer: true,
            timeout: 60_000,
        },
    ],
});
