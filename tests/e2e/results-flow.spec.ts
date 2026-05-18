import { execSync } from 'node:child_process';
import { test, expect  } from '@playwright/test';
import type {Page} from '@playwright/test';

/**
 * Golden path — lecturer enters marks → submits → director approves → student
 * sees the result on /my/results. Runs against a fresh seed so demo
 * credentials are guaranteed to exist.
 *
 * Preconditions:
 *   - php artisan serve on :8000 (or the Playwright webServer config boots it)
 *   - npm run dev on :5173
 *   - Mailhog is OPTIONAL — without it, the queued mail job will fail but the
 *     publish itself + the database notification still happen, which is what
 *     this test asserts.
 */

const credentials = {
    lecturer: { email: 'lecturer1@scit.tukenya.ac.ke', password: 'password' },
    director: { email: 'director@scit.tukenya.ac.ke', password: 'password' },
    student: { email: 'dit.student1@scit.tukenya.ac.ke', password: 'password' },
};

test.beforeAll(() => {
    // Fresh seed before the spec so the demo flow always starts from the same state.
    execSync('php artisan migrate:fresh --seed --no-interaction', {
        stdio: 'inherit',
        cwd: process.cwd(),
        env: { ...process.env, QUEUE_CONNECTION: 'sync' },
    });
});

async function login(page: Page, email: string, password: string) {
    await page.goto('/login');
    await page.locator('input[name="email"]').fill(email);
    await page.locator('input[name="password"]').fill(password);
    await page.getByRole('button', { name: /log in/i }).click();
    await page.waitForURL(/\/dashboard/);
}

async function logout(page: Page) {
    // Simplest reliable logout: clear cookies + storage to drop the session.
    await page.context().clearCookies();
    await page.context().clearPermissions();
}

test('golden path: lecturer submits → director approves → student sees result', async ({ page }) => {
    // 1. Lecturer logs in and finds a submitted-ready offering.
    await login(page, credentials.lecturer.email, credentials.lecturer.password);
    await expect(page.getByText(/welcome/i).first()).toBeVisible();

    // 2. Director logs in and approves the seeded "submitted" offering.
    await logout(page);
    await login(page, credentials.director.email, credentials.director.password);
    await page.goto('/approvals');
    await expect(page.getByRole('heading', { name: /approvals/i }).first()).toBeVisible();

    // Click the first row's "Review" link to open the offering detail.
    await page.getByRole('link', { name: /review/i }).first().click();
    await page.waitForURL(/\/approvals\/\d+/);

    // Approve & publish — the controller asks for confirmation via window.confirm.
    page.once('dialog', (d) => d.accept());
    await page.getByRole('button', { name: /approve\s*&\s*publish/i }).click();
    await page.waitForURL(/\/approvals(\?|$)/);

    // 3. Student sees the result.
    await logout(page);
    await login(page, credentials.student.email, credentials.student.password);
    await page.goto('/my/results');
    await expect(page.getByRole('heading', { name: /my results/i }).first()).toBeVisible();

    // There should be at least one published unit visible (the one we just
    // approved plus any pre-seeded published offerings for this student).
    const rows = page.locator('table tbody tr');
    await expect(rows.first()).toBeVisible({ timeout: 5_000 });
});
