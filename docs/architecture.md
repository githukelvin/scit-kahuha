# Architecture overview

This document explains how a request flows through SCIT RMS and where each layer of the code lives.

## High-level request flow

```mermaid
sequenceDiagram
    autonumber
    participant B as Browser
    participant I as Inertia (Vite)
    participant L as Laravel Router
    participant M as Middleware (auth + verified + role:*)
    participant C as Controller (App\Http\Controllers\{Role}\…)
    participant S as Service (ResultComputer / ReportsService / Sms / Transcript)
    participant DB as MySQL (Eloquent)
    participant E as Event Dispatcher
    participant Q as Queue (database driver)
    participant N as Notification (Mail + SMS + database channels)

    B->>I: Click/submit
    I->>L: HTTP request with CSRF + session
    L->>M: middleware stack
    M->>C: controller method
    C->>S: domain operation
    S->>DB: read / write
    S-->>C: result
    C->>E: ResultsPublished / ComplaintResolved
    E->>Q: enqueue Notify…Listener (ShouldQueue)
    Q->>N: $user->notify(...)
    N->>DB: notifications row
    N-->>B: (out-of-band) mail + SMS
    C-->>I: Inertia::render('page/name', $props)
    I-->>B: React page hydrated
```

## Layered responsibility

| Layer | Where it lives | What it does |
|---|---|---|
| **Routing** | `routes/{web,admin,teaching,approvals,student,reports}.php` | One file per role-prefix. Middleware enforces auth + verified + role. |
| **Middleware** | Spatie `role` alias (`bootstrap/app.php`) + Laravel default stack | Authentication, email verification, role gating, CSRF. |
| **Controllers** | `app/Http/Controllers/{Admin,Director,Lecturer,Reports,Student,Settings}/` | Thin — read request, call a service, return Inertia render or RedirectResponse. |
| **Form Requests** | `app/Http/Requests/{Admin,Director,Lecturer,Student}/` | `authorize()` checks the user's role; `rules()` validates input. |
| **Services** | `app/Services/` | Stateless domain logic. Receive Eloquent models / IDs, return Collections / arrays. Examples: `ResultComputer`, `StudentTranscript`, `ReportsService`, `Sms\SmsManager`. |
| **Models** | `app/Models/` | Eloquent only. Relationships, casts, status constants, helper predicates (`Result::isPass()`, `Complaint::isActive()`). |
| **Events** | `app/Events/` | Simple value carriers (`ResultsPublished($offering)`, `ComplaintResolved($complaint)`). |
| **Listeners** | `app/Listeners/` | `ShouldQueue`; loaded by Laravel auto-discovery from the typehint on `handle()`. **Never bind these explicitly in AppServiceProvider** — see `docs/conventions.md`. |
| **Notifications** | `app/Notifications/` | `via()` declares `[mail, SmsChannel::class, 'database']`. Each notification owns its `toMail`, `toSms`, `toDatabase` rendering. |
| **SMS** | `app/Services/Sms/` | Driver abstraction (`SmsDriver` interface, `SmsManager` facade). Drivers: `LogSmsDriver` (dev) and `AfricasTalkingSmsDriver` (prod). |
| **Exports** | `app/Exports/` | `WithMultipleSheets` xlsx builders (currently only `ReportsExport`). |
| **PDFs** | `resources/views/pdf/result-slip.blade.php` + `app/Services/StudentTranscript` | dompdf-rendered student transcript. |
| **Frontend** | `resources/js/pages/{role}/` | Inertia pages. Each page reads its `Props` typed shape and renders shadcn primitives. |
| **Charts** | `resources/js/components/charts/` | Recharts wrappers (`PassRateChart`, `GradeDistributionChart`, `GpaTrendChart`). |
| **Tests** | `tests/Feature/` + `tests/Unit/` + `tests/e2e/` | Pest for backend (175), Playwright for golden-path E2E (1). |

## Notification pipeline (deeper dive)

A publish or complaint-resolve operation:

1. The relevant controller calls `ResultComputer::publish()` or `ComplaintsController::update()`.
2. The service performs its DB transaction and at the end dispatches the domain event (`ResultsPublished::dispatch($offering)` / `ComplaintResolved::dispatch($complaint)`).
3. Laravel's auto-discovered listener (`NotifyStudentsOfResults` / `NotifyStudentOfComplaintResolution`) is `ShouldQueue` — the job is pushed to the `jobs` table.
4. `php artisan queue:listen` (run by `composer dev`) picks the job up and invokes `handle()`.
5. The listener loops over enrolled students (or the single complainant) and calls `$user->notify(new XNotification($model))`.
6. The notification's `via()` returns three channels:
   - `mail` → SMTP → Mailhog at `localhost:1025`.
   - `SmsChannel::class` → `SmsManager` → log driver in dev (writes `[sms:log] outbound` to `storage/logs/laravel.log`).
   - `database` → row inserted into the `notifications` table, visible at `/admin/notifications`.

## Why the layering matters

- **Tests are fast** because every domain operation is reachable through a service method or a request — no need to spin up the whole HTTP stack to test pass-rate math.
- **Channels are swappable**: setting `SMS_DRIVER=africastalking` flips dev → prod with zero code changes.
- **Listeners are queueable** so a 30-student offering publish doesn't block the director's response.
- **Role gating is one line** per route file — the Spatie middleware handles 403s consistently.
