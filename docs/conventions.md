# Coding conventions & gotchas

These are the lived-with rules of this codebase. Following them keeps the test suite green and the diff reviewable.

## Naming

- **Models**: singular PascalCase (`UnitOffering`, `Complaint`).
- **Database tables**: plural snake_case (`unit_offerings`, `complaints`).
- **Routes / route names**: kebab-case URIs, dot-separated names grouped by role prefix (`approvals.complaints.index`).
- **Controllers**: `App\Http\Controllers\{Role}\{Domain}Controller`. Always namespaced by role even if the controller is read-only.
- **Form Requests**: `App\Http\Requests\{Role}\{Action}{Domain}Request`. `authorize()` first, `rules()` second. No `attributes()` unless needed.
- **Services**: stateless classes under `App\Services\`. Constructor-inject dependencies, never use facades inside a service if you can avoid it. Methods return Collections, arrays or scalars — never Inertia responses.
- **Events**: past-tense (`ResultsPublished`, `ComplaintResolved`).
- **Listeners**: imperative (`NotifyStudentsOfResults`).
- **React pages**: lowercase-kebab folder names (`resources/js/pages/student/complaints/index.tsx`). Page component is PascalCase, default export.
- **Test methods**: `test_snake_case_describes_behaviour`. Pint enforces `php_unit_method_casing`.

## Folder layout

- One route file per role (`routes/admin.php`, `routes/student.php`, …).
- One controller subdir per role under `app/Http/Controllers/`.
- Services live in `app/Services/`. SMS drivers in `app/Services/Sms/`.
- Inertia pages mirror the role-prefix structure (`resources/js/pages/student/`).
- All tests live in `tests/Feature/` or `tests/Unit/`. E2E specs in `tests/e2e/`.

## Commit messages

- Sprint commits: `Sprint N: <one-line summary>`
- Bug fix on top of a sprint: `fix(sprint-N): <one-line summary>`
- Co-author trailer when AI-assisted: `Co-Authored-By: Claude Opus 4.7 (1M context) <noreply@anthropic.com>`
- Always describe the WHY in the body. Don't list files (the diff does that).

## Gotchas (codified after each incident)

### 1. Never bind an auto-discovered listener twice

**The rule**: do not call `Event::listen(SomeEvent::class, SomeListener::class)` in `AppServiceProvider::boot()` for a listener whose `handle()` typehints the event. Laravel 11+ auto-discovers it.

**Why it bit us**: Sprint 5 publish dispatched 30 notifications per enrolled student because the listener fired twice — once via auto-discovery, once via the explicit binding. We only caught it during validation pass, not during the test run (the tests called the listener directly or faked the event).

**Regression test**: `tests/Feature/Complaints/ComplaintResolvedNotificationTest::test_listener_is_registered_exactly_once`.

### 2. `ProgrammeFactory` has only 5 unique codes

**The rule**: when writing factory-chain tests, share parent entities explicitly. `Complaint::factory()->create(['student_id' => $base->student_id, …])` instead of building a fresh chain.

**Why**: `ProgrammeFactory::definition()` uses `faker->unique()->randomElement(['DIT','BSCC','DBIT','BSEE','BSCS'])`. Faker's `unique()` state persists across the entire test process — exhausting after the sixth fresh Programme factory call.

### 3. `MigrationRollbackTest` step count

Bump the `--step` argument every sprint that adds a new migration. Current value: `12`. Also add the new table to the `Schema::hasTable(...)` assertions both before and after rollback.

### 4. `Event::fake([X])` in seeders

`DemoDataSeeder::seedPublishedResults()` and `seedComplaints()` wrap their fan-out calls in `Event::fake([ResultsPublished::class])` and `Event::fake([ComplaintResolved::class])` respectively. Without this, `migrate:fresh --seed` queues 30+ notification jobs every time.

### 5. Listener short-circuits on missing relations

`NotifyStudentOfComplaintResolution::handle()` and `NotifyStudentsOfResults::handle()` both null-check the student → user chain before calling `notify()`. Tested for both: a hard-deleted student or a null `user_id` returns silently rather than throwing.

### 6. SMS channel returns null when no phone is set

`SmsChannel::send()` checks `routeNotificationFor('sms')` (which calls `User::routeNotificationForSms()` returning `$this->phone`). A user with `phone === null` silently skips SMS but still gets mail and a database notification row. Documented in `docs/architecture.md`.

### 7. Filter Selects via querystring, not path params

For the `/reports` filter dropdowns, the page uses `router.get('/reports', {semester, programme}, { preserveScroll: true, preserveState: false })` rather than separate paths. Keeps state simple, plays nice with the export button which composes the same querystring into the download href.

### 8. Inertia tests use `getOriginalContent()`, not `getData()`

`getData()` doesn't exist on `Illuminate\Http\Response`. Use `$response->toResponse($request)->getOriginalContent()['page']['props']` when you need to assert on the raw payload outside of `assertInertia(...)`.

### 9. `composer ci:check` is the source of truth

Always run it before pushing. It runs (in order): ESLint, Prettier check, tsc, Pint, Pest. Format with `npm run format && vendor/bin/pint` before re-running if anything fails. Never `--skip-tests`.

### 10. Wayfinder regen after route changes

`php artisan wayfinder:generate` rewrites `resources/js/{routes,actions}/`. Run it after adding or renaming a route. The Vite plugin also regenerates on every `npm run build`.

## When in doubt

- Check `PLAN.md` §12-§20 close-out summaries for the per-sprint context.
- Check the equivalent code in an earlier sprint (e.g. `ResultsPublishedNotification` is the canonical template for `ComplaintResolvedNotification`).
- Run `composer ci:check` — if it's green, ship.
