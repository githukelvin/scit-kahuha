# Pest test coverage snapshot

Captured on 2026-05-18 by `php artisan test`. Numeric line-by-line coverage requires Xdebug or PCOV — neither is installed in the current dev environment, so this document is a per-class breakdown of the green test count instead.

## Headline

```
OK (175 tests, 546 assertions)
Duration: ~16-18 s on a cold cache (SQLite :memory: per-test).
```

## Breakdown by area

| Area | Test class | Count |
|---|---|---|
| **Auth** | `Tests\Feature\Auth\*` | ~14 |
| **Admin CRUD** | `Tests\Feature\Admin\{Programme,Unit,Semester,User,Student,UnitOffering,Enrollment}Crud` | 35 |
| **Admin notifications** | `Tests\Feature\Admin\NotificationsTest` | included above |
| **Marks** | `Tests\Feature\Lecturer\MarksTest`, `Tests\Feature\Lecturer\ImportTest` | 12 |
| **Approvals** | `Tests\Feature\Director\ApprovalTest` | 7 |
| **Result computation** | `Tests\Unit\Services\ResultComputerTest`, `Tests\Feature\Director\PublishTest` | 8 |
| **Student transcript** | `Tests\Feature\Student\ResultsTest`, `Tests\Unit\Services\StudentTranscriptTest` | 11 |
| **Notifications (publish)** | `Tests\Feature\Notifications\ResultsPublishedTest` | 12 |
| **SMS driver** | `Tests\Unit\Sms\LogSmsDriverTest` | 1 |
| **Complaints — student** | `Tests\Feature\Complaints\StudentComplaintsTest` | 7 |
| **Complaints — lecturer** | `Tests\Feature\Complaints\LecturerComplaintsTest` | 7 |
| **Complaints — director audit** | `Tests\Feature\Complaints\DirectorComplaintsAuditTest` | 2 |
| **Complaints — notification** | `Tests\Feature\Complaints\ComplaintResolvedNotificationTest` | 7 |
| **Complaints — model unit** | `Tests\Unit\Models\ComplaintTest` | 3 |
| **Reports — service** | `Tests\Unit\Services\ReportsServiceTest` | 5 |
| **Reports — access** | `Tests\Feature\Reports\ReportsAccessTest` | 4 |
| **Reports — page props** | `Tests\Feature\Reports\ReportsPagePropsTest` | 4 |
| **Reports — export** | `Tests\Feature\Reports\ReportsExportTest` | 3 |
| **Migrations** | `Tests\Feature\Database\MigrationRollbackTest` | 1 |
| **Settings (Fortify)** | `Tests\Feature\Settings\*` | ~6 |
| **Two-factor challenge** | `Tests\Feature\Auth\TwoFactorChallengeTest` | 2 |
| **Verification notification** | `Tests\Feature\Auth\VerificationNotificationTest` | 2 |

Total: **175 tests, 546 assertions, 100 % pass-rate.**

## Regression tests worth keeping

Three tests are explicit regressions for incidents caught during sprint validation passes:

1. `Tests\Feature\Notifications\ResultsPublishedTest::test_compute_does_not_dispatch_event` — guards the Sprint 3/5 separation between "compute" and "publish".
2. `Tests\Feature\Complaints\ComplaintResolvedNotificationTest::test_listener_is_registered_exactly_once` — guards the Sprint 5 double-fire defect from recurring.
3. `Tests\Feature\Complaints\StudentComplaintsTest::test_cannot_file_duplicate_active_complaint` — guards the no-active-duplicate rule on the complaint form.

## Coverage caveats

- **No line-by-line coverage**: requires installing Xdebug (`sudo apt install php8.4-xdebug` + enabling `xdebug.mode=coverage` in `/etc/php/8.4/cli/php.ini`) or PCOV.
- **Frontend not covered by Pest**: a Vitest + React Testing Library suite is deliberately deferred (`B3` in `DELIVERABLES.md`).
- **E2E covered by one Playwright spec** (`tests/e2e/results-flow.spec.ts`) — the golden mark-to-publish-to-student-result path.

To collect line coverage when Xdebug is installed:

```bash
php -dxdebug.mode=coverage vendor/bin/pest --coverage --min=70
```

The CI configuration accepts a `--min=70` threshold per `PLAN.md` §7 — exceed it before submitting.
