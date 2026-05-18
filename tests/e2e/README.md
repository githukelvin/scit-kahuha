# E2E tests

Playwright golden-path spec. Runs against a real Laravel app on `http://127.0.0.1:8000`.

## Running

```bash
# Option 1 — Playwright boots artisan + vite for you
npm run test:e2e

# Option 2 — bring your own dev server
composer dev   # in one terminal
npm run test:e2e   # in another (Playwright reuses the existing server)

# Headed (debug)
npx playwright test --headed --workers=1

# HTML report
npx playwright show-report tests/e2e-report
```

## Notes

- `tests/e2e/results-flow.spec.ts` runs `php artisan migrate:fresh --seed` in `beforeAll` to guarantee a clean state. Don't run this against a database with real data you care about.
- The spec uses `QUEUE_CONNECTION=sync` for the seed so the seeded published-results don't fan out 30 queued notification jobs.
- Browser binaries live under `~/.cache/ms-playwright/`. To re-download: `npx playwright install chromium`.

## Adding more E2E specs

- Drop new `.spec.ts` files in this directory.
- Reuse the `login()` / `logout()` helpers from `results-flow.spec.ts`.
- Keep them serial — the spec assumes exclusive use of the DB.
