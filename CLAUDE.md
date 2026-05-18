# CLAUDE.md — context for AI sessions

This file orients future Claude (or any AI agent) so it can usefully help on this codebase without rediscovering everything.

## Project at a glance

- **What**: SCIT Results Management System — diploma project for Kahuha Kelvin Kahuha at TUK SCIT.
- **Status**: All 8 sprints shipped (Sprints 0–7 functional, Sprint 8 polish + docs + E2E). 175 Pest tests + 1 Playwright spec, all green. `master`/`main` synced to <https://github.com/githukelvin/scit-kahuha>.
- **Where the spec lives**: `../PLAN.md` and `../DELIVERABLES.md` (one directory up from this repo, in the parent `kahuha/` workspace). The PLAN file contains the full sprint history (§12–§20 close-out summaries).

## Tech stack

- **Backend**: PHP 8.4, Laravel 13.9, Pest, Spatie Permission (roles), Laravel Fortify (auth), maatwebsite/excel (xlsx), dompdf, Africa's Talking SDK.
- **Frontend**: React 19, TypeScript, Inertia 3, Tailwind v4, shadcn/ui (26 components), Wayfinder typed actions, recharts.
- **Testing**: Pest (175 tests across Unit + Feature), Playwright (1 golden-path E2E).
- **DB**: MySQL 8 (or SQLite for the test env via `:memory:`).
- **Queue**: `database` driver. Listeners that implement `ShouldQueue` are processed by `php artisan queue:listen` (started by `composer dev`).

## Repository layout (only the load-bearing dirs)

```
app/
  Events/                 # Domain events (ResultsPublished, ComplaintResolved)
  Exports/                # maatwebsite/excel exports (ReportsExport + Sheets)
  Http/Controllers/
    Admin/                # CRUD + notifications viewer
    Director/             # approvals + complaints audit
    Lecturer/             # marks + complaints
    Reports/              # /reports dashboard + xlsx export
    Settings/             # profile, security, appearance
    Student/              # results + PDF + complaints
  Http/Middleware/        # Inertia, appearance, role (via Spatie)
  Http/Requests/          # Form requests organised per role
  Listeners/              # ShouldQueue listeners (auto-discovered)
  Models/                 # Eloquent models
  Notifications/
    Channels/SmsChannel   # Custom SMS channel
  Services/               # Stateless domain services (ResultComputer, ReportsService, StudentTranscript, Sms)
database/
  factories/, migrations/, seeders/DemoDataSeeder.php
resources/js/
  components/             # shadcn primitives + DataTable + charts
  layouts/                # app-layout + auth-layout
  pages/                  # Inertia pages, organised per role
  routes/, actions/       # Wayfinder-generated (DO NOT edit manually)
routes/
  admin.php, approvals.php, reports.php, student.php, teaching.php, web.php
tests/
  Feature/                # HTTP + integration
  Unit/                   # services + models
  e2e/                    # Playwright spec(s)
scripts/
  backup.sh, restore.sh, demo-reset.sh
docs/
  architecture.md, routes.md, database.md, conventions.md,
  uat-checklist.md, coverage-report.md,
  manuals/, diagrams/, screenshots/
```

## Sprint history (one-line each)

- **Sprint 0** — Laravel 13 + React 19 + Inertia + shadcn + spatie roles scaffold.
- **Sprint 1** — Admin CRUD for the 7 domain entities + DataTable + role-gated nav.
- **Sprint 2** — Lecturer marks entry, CSV/XLSX import, submit-for-approval workflow.
- **Sprint 3** — Director approve/reject + `ResultComputer` service + publish.
- **Sprint 4** — Student results page + branded TUK/SCIT PDF transcript (dompdf).
- **Sprint 5** — Email + SMS + database notifications on publish. Mailhog wiring, log-based SMS driver, AT driver gated behind env flag.
- **Sprint 6** — Complaints module: student raise → lecturer resolve → director audit.
- **Sprint 7** — Reports + analytics dashboard (Recharts), 3-sheet Excel export, role:director|admin.
- **Sprint 8** — Polish, E2E test, repo docs, user manuals, Mermaid diagrams, UAT checklist, scripts.

## Demo credentials

| Role | Email | Password |
|---|---|---|
| Admin | `admin@scit.tukenya.ac.ke` | `password` |
| Director | `director@scit.tukenya.ac.ke` | `password` |
| Lecturer 1–3 | `lecturer{1,2,3}@scit.tukenya.ac.ke` | `password` |
| Student DIT 1–15 | `dit.student{1..15}@scit.tukenya.ac.ke` | `password` |
| Student BSCC 1–15 | `bscc.student{1..15}@scit.tukenya.ac.ke` | `password` |

## Gotchas — things that bit us once, don't bite us again

1. **Never add explicit `Event::listen` for an auto-discovered listener.** Laravel 11+ auto-discovers event listeners from the typehinted `$event` parameter on `handle()`. Adding `Event::listen` in `AppServiceProvider::boot()` *on top* causes the listener to fire **twice**. See `PLAN.md` §17 — Sprint 5 had this defect; the regression is now caught by `test_listener_is_registered_exactly_once` in `tests/Feature/Complaints/ComplaintResolvedNotificationTest.php`.
2. **`ProgrammeFactory` has only 5 unique codes** (DIT/BSCC/DBIT/BSEE/BSCS) and uses `faker->unique()->randomElement()`. Heavy factory-chain tests can exhaust this. When writing factory-chain tests, share parent entities explicitly (`Complaint::factory()->create(['student_id' => $base->student_id, …])`).
3. **`MigrationRollbackTest --step` count needs updating** each sprint that adds a migration. Current value: 12 (9 domain + notifications + phone-on-users + complaints).
4. **`Event::fake([X])` inside seeders** — the published-results and complaints seeders MUST wrap their fan-out call to prevent queueing 30+ notification jobs on every `migrate:fresh --seed`.
5. **Pint runs after Prettier in `composer ci:check`** — if you Pint-fix a PHP file and then ESLint complains, run `vendor/bin/pint` first, then `npm run lint -- --fix && npm run format`.
6. **`getOriginalContent()` in tests**, not `getData()`. Inertia's response wrapper doesn't have a `getData()` method.

## How to add a new role-prefixed route file

```bash
# 1. Create routes/X.php with `Route::middleware(['auth','verified','role:X'])->prefix('x')->name('x.')->group(...)`
# 2. Include it from routes/web.php with `require __DIR__.'/X.php';`
# 3. php artisan route:list --path=x to verify
# 4. Add `php artisan wayfinder:generate` to refresh frontend route helpers
```

## How to run the system

```bash
scripts/demo-reset.sh && composer dev
# in another terminal:
mailhog
# Visit http://127.0.0.1:8000
```

## How to push to GitHub

The repo is on branch `main`, tracking `origin/main`. Standard:

```bash
git status
git add <paths>
git commit -m "Sprint N: ..."
git push origin main
```

Always preserve the per-sprint commit cadence — each sprint should land as one (or at most two) clear commits, never amend a published commit.
