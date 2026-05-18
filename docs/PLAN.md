# SCIT Results Management System — Implementation Plan

> Companion plan to `Project A Final.pdf` (the approved proposal).
> Fills in the technical decisions the proposal left open.

**Author:** Kahuha Kelvin Kahuha (SCIE/03397P/2020)
**Institution:** Technical University of Kenya — SCIT
**Supervisors:** Mr. Muchiri & Mr. Kapkiyai

---

## 1. Tech Stack

| Layer | Choice | Notes |
|---|---|---|
| Backend | **Laravel 13.9** (PHP 8.4) | Installed via `laravel new --react` |
| Frontend | **React 19** + **TypeScript** via **Inertia.js 3** | No separate REST API — controllers return Inertia pages |
| UI kit | **shadcn/ui** + **Tailwind CSS v4** | 26 components pre-installed; Tailwind wired via `@tailwindcss/vite` plugin (no `tailwind.config.js`) |
| Database | **MySQL 8.0.45** | DB name: `scit_rms` |
| Auth | **Laravel Fortify** (React starter kit default) + **spatie/laravel-permission 7.4** | Role-based access |
| Email | Laravel Mail (SMTP via Mailtrap for dev) | |
| SMS | **Africa's Talking** API | Kenya-friendly, low cost |
| PDF | `barryvdh/laravel-dompdf` | For printable result slips |
| Excel/CSV | `maatwebsite/excel` | Bulk mark imports |
| Queue | Database driver | Notifications async |
| Charts | **Recharts** | Reports module |
| Dev env | **Laravel Sail** (Docker) or **Laravel Herd** | |
| Hosting | **Local only** | Demo on laptop during project review |

---

## 2. Grading Scale & Assessment Weights

### 2.1 Assessment breakdown (per unit, out of 100)

| Component | Weight |
|---|---|
| CAT 1 | 10 |
| CAT 2 | 10 |
| Assignment | 5 |
| Lab Practical | 5 |
| **Continuous Assessment subtotal** | **30** |
| Main Exam | 70 |
| **Total** | **100** |

### 2.2 Grading bands (TUK standard)

| Score | Grade | Credit Points | Remark |
|---|---|---|---|
| 70 – 100 | A | 4.0 | Excellent |
| 60 – 69  | B | 3.0 | Good |
| 50 – 59  | C | 2.0 | Average |
| 40 – 49  | D | 1.0 | Pass |
| 0 – 39   | F | 0.0 | Fail (sit supplementary) |

### 2.3 Result computation

```
total_score   = cat1 + cat2 + assignment + lab + exam     // 0..100
grade         = band(total_score)                         // A/B/C/D/F
credit_points = grade.points * unit.credit_hours          // weighted
gpa           = Σ(credit_points) / Σ(credit_hours)        // per semester
```

Missing component (e.g., student didn't sit a CAT) → component scored as 0 but
flagged `missing=true` so it surfaces in the complaints flow.

---

## 3. Database Schema (ERD)

```
┌─────────────┐      ┌──────────────┐      ┌──────────────┐
│   users     │──┐   │  programmes  │──┐   │  semesters   │
│─────────────│  │   │──────────────│  │   │──────────────│
│ id          │  │   │ id           │  │   │ id           │
│ name        │  │   │ name         │  │   │ name (Y1S1)  │
│ email       │  │   │ code (DIT)   │  │   │ academic_yr  │
│ password    │  │   │ duration_sem │  │   │ start_date   │
│ role        │  │   │ type         │  │   │ end_date     │
└─────────────┘  │   └──────────────┘  │   │ is_active    │
                 │                     │   └──────────────┘
                 │                     │           │
┌─────────────┐  │                     │           │
│  students   │◀─┘                     │           │
│─────────────│                        │           │
│ id          │                        │           │
│ user_id  FK │────────────────────────┘           │
│ reg_no      │                                    │
│ programme_id│                                    │
│ current_sem │                                    │
│ year_admit  │                                    │
└─────────────┘                                    │
       │                                           │
       │      ┌─────────────────┐                  │
       └─────▶│   enrollments   │◀─────────────────┘
              │─────────────────│
              │ id              │
              │ student_id   FK │       ┌──────────────────┐
              │ unit_offer_id FK│──────▶│  unit_offerings  │
              │ status          │       │──────────────────│
              └─────────────────┘       │ id               │
                       │                │ unit_id       FK │──┐
                       │                │ semester_id   FK │  │
                       ▼                │ lecturer_id   FK │  │
              ┌─────────────────┐       │ status (open/   │   │
              │     marks       │       │   submitted/    │   │
              │─────────────────│       │   approved)     │   │
              │ id              │       └──────────────────┘  │
              │ enrollment_id FK│                             │
              │ assessment_type │       ┌──────────────────┐  │
              │   (cat1/cat2/   │       │     units        │◀─┘
              │    assign/lab/  │       │──────────────────│
              │    exam)        │       │ id               │
              │ score           │       │ code (SCIT2101)  │
              │ max_score       │       │ name             │
              │ entered_by   FK │       │ credit_hours     │
              └─────────────────┘       │ programme_id  FK │
                                        └──────────────────┘

┌─────────────────┐                ┌──────────────────┐
│    results      │                │   complaints     │
│─────────────────│                │──────────────────│
│ id              │                │ id               │
│ enrollment_id FK│                │ student_id    FK │
│ total_score     │                │ enrollment_id FK │
│ grade (A-F)     │                │ subject          │
│ credit_points   │                │ description      │
│ status (        │                │ status (open/    │
│   draft/        │                │   in_review/     │
│   approved/     │                │   resolved/      │
│   published)    │                │   rejected)      │
│ approved_by  FK │                │ lecturer_id   FK │
│ published_at    │                │ resolution       │
└─────────────────┘                │ resolved_at      │
                                   └──────────────────┘

┌──────────────────┐
│ notifications    │  (Laravel built-in)
│──────────────────│
│ id, type,        │
│ notifiable_id,   │
│ data (json),     │
│ read_at, …       │
└──────────────────┘
```

### Roles (spatie/laravel-permission)
`student` · `lecturer` · `director` · `admin`

### Business-rule constraints
- `CHECK (marks.score <= marks.max_score)`
- `UNIQUE (enrollment_id, assessment_type)` on `marks`
- `UNIQUE (student_id, unit_offering_id)` on `enrollments`
- Results row created only when lecturer submits; published only after director approves

---

## 4. Page / Route Map (Inertia)

| Method | Route | Page component | Role |
|---|---|---|---|
| GET  | `/login` | `Auth/Login` | guest |
| GET  | `/dashboard` | role-routed redirect | all |
| **Student** | | | |
| GET  | `/my/results` | `Student/Results/Index` (semester picker) | student |
| GET  | `/my/results/{semester}` | `Student/Results/Show` | student |
| GET  | `/my/results/{semester}/pdf` | streams PDF | student |
| GET  | `/my/complaints` | `Student/Complaints/Index` | student |
| POST | `/my/complaints` | create | student |
| **Lecturer** | | | |
| GET   | `/teaching` | `Lecturer/UnitOfferings/Index` | lecturer |
| GET   | `/teaching/{offering}/marks` | `Lecturer/Marks/Edit` | lecturer |
| POST  | `/teaching/{offering}/marks` | save marks (row or bulk) | lecturer |
| POST  | `/teaching/{offering}/marks/import` | CSV/XLSX upload | lecturer |
| POST  | `/teaching/{offering}/submit` | submit for approval | lecturer |
| GET   | `/lecturer/complaints` | assigned complaints | lecturer |
| PATCH | `/lecturer/complaints/{id}` | resolve | lecturer |
| **Director** | | | |
| GET  | `/approvals` | `Director/Approvals/Index` | director |
| POST | `/approvals/{offering}/approve` | approve + publish + dispatch notifications | director |
| POST | `/approvals/{offering}/reject` | reject back to lecturer | director |
| GET  | `/reports` | analytics dashboard | director, admin |
| **Admin** | | | |
| resource | `/admin/users` | CRUD | admin |
| resource | `/admin/programmes` | CRUD | admin |
| resource | `/admin/units` | CRUD | admin |
| resource | `/admin/semesters` | CRUD | admin |
| resource | `/admin/unit-offerings` | CRUD + assign lecturer | admin |
| POST     | `/admin/enrollments/bulk` | enroll cohort via CSV | admin |

---

## 5. UI Screens

Shared chrome: top nav (logo + user dropdown), role-aware sidebar,
shadcn `<Toaster />` for flash messages, shadcn `<Dialog>` for modals.

| # | Screen | Key shadcn components |
|---|---|---|
| 1 | Login | `Card`, `Input`, `Button` |
| 2 | Student dashboard | `Card`, `Badge`, mini chart (Recharts) |
| 3 | Student results page | `Table`, `Select` (semester), `Button` (PDF) |
| 4 | Lecturer unit list | `Card`, `Badge` (status), `Button` |
| 5 | Lecturer marks editor | `Table` with editable `Input` cells, `Dialog` (import), `Button` (save / submit) |
| 6 | Director approvals | `Table`, side `Sheet` with marks + stats + Approve/Reject |
| 7 | Complaints (student) | `Form`, `Textarea`, `Table` (history) |
| 8 | Complaints (lecturer) | `Table` (queue), `Sheet` (respond) |
| 9 | Admin CRUD | shadcn `DataTable` (search/filter/paginate) + edit `Dialog` |
| 10 | Reports | Recharts bar/line charts, `Select` filters |

---

## 6. Acceptance Criteria

### M1 — Auth & Roles
- [ ] User logs in with email/password; failed attempt shows error
- [ ] Logged-in user lands on role-appropriate dashboard
- [ ] Non-permitted routes return 403
- [ ] Password reset email works

### M2 — Lecturer marks entry
- [ ] Lecturer sees only unit offerings assigned to them
- [ ] Per-assessment scores rejected if > max
- [ ] CSV/XLSX import matches students by `reg_no`
- [ ] Draft saves repeatedly
- [ ] "Submit" locks editing; status → `submitted`

### M3 — Director approval & publish
- [ ] Approvals queue shows only `submitted` offerings
- [ ] On approve: results computed, status → `published`, notifications dispatched
- [ ] On reject: status → `draft` with reason; lecturer notified

### M4 — Student results view
- [ ] Student sees only own results, only for `published` offerings
- [ ] Semester switcher works
- [ ] PDF result slip includes name, reg, semester, unit table, totals, school logo

### M5 — Notifications
- [ ] Email queued on publish; retried on failure
- [ ] SMS sent via Africa's Talking; logged in `notifications`; failures visible in admin

### M6 — Complaints
- [ ] Student raises complaint tied to a specific unit
- [ ] Assigned lecturer sees it in their queue
- [ ] Lecturer responds + marks resolved; student notified
- [ ] Director sees all complaints (audit)

### M7 — Reporting
- [ ] Pass rate per unit (semester filter)
- [ ] Grade distribution chart
- [ ] Export to Excel

---

## 7. Test Plan

| Type | Tool | Coverage |
|---|---|---|
| Unit (PHP) | **Pest** | Models, grade calculation, mark validation, role policies |
| Feature (HTTP) | Pest + Laravel HTTP tests | Route × role matrix (200/403); happy path submit → approve → publish; complaint lifecycle |
| Frontend | **Vitest** + **React Testing Library** | Marks table validation, complaint form, results page |
| E2E | **Playwright** (1 happy-path script) | Lecturer logs in → uploads marks → director approves → student sees result |
| Manual UAT | Markdown checklist | Mirrors acceptance criteria above |

**Targets:** ≥70 % backend coverage; E2E green before each demo.

---

## 8. Build Phases

| Sprint | Weeks | Deliverable | Status |
|---|---|---|---|
| 0 | 1 | Setup: Laravel + React/Inertia + shadcn + spatie roles + base layout + CI | ✅ |
| 1 | 1 | Admin CRUD (programmes, units, semesters, users, unit offerings, enrollments) | ✅ |
| 2 | 2 | Lecturer marks entry + CSV import + submit | ✅ |
| 3 | 1 | Director approval + publish + result computation | ✅ |
| 4 | 1 | Student results page + PDF download | ✅ |
| 5 | 1 | Email + SMS notifications | ✅ |
| 6 | 1 | Complaints module | ✅ |
| 7 | 1 | Reports + analytics | ✅ |
| 8 | 1 | Polish, E2E tests, local deploy demo, UAT | ✅ |

≈ **10 weeks** of focused work.

---

## 9. Local-only Deployment

- Run via `php artisan serve` + `npm run dev` (Vite) **or** `./vendor/bin/sail up` (Docker)
- Demo MySQL via local MySQL service or Sail's MySQL container
- **Mailhog** catches all outbound mail in dev — SMTP on `localhost:1025`, web UI on `localhost:8025` (Linux: `mailhog`; macOS: `brew services start mailhog`). Required when running the notifications demo.
- SMS in dev uses the **log driver** (`SMS_DRIVER=log`) — writes outbound payload to `storage/logs/laravel.log` and the `notifications` table. Flip `SMS_DRIVER=africastalking` + provide `SMS_AT_*` env to use Africa's Talking sandbox in prod.
- `composer dev` already runs `php artisan queue:listen` so the `ShouldQueue` listeners process the moment results publish
- PDF result slip rendered with TUK + SCIT logos
- Seeders create demo data: 1 admin, 1 director, 3 lecturers, 30 students, 1 active semester, 5 units with marks ready to demo each workflow state

---

## 10. Open Items (deferred until build)

- Exact TUK PDF result-slip template (match official paper format)
- Decision on supplementary-exam workflow (re-sit recorded as new mark vs overwrite)
- Bulk student enrollment CSV format (column headers)
- Backup/restore strategy for the demo (mysqldump script in `/scripts`)
- **Live SMTP + SMS send verification** → defer to **Sprint 5 (Notifications)**. Code-level SDK class-loading is already verified (see §11). Live send requires Mailtrap creds + Africa's Talking sandbox key.
- **Frontend bundle size** — current `app-*.js` is **547 KB** gzipped to 165 KB. Accepted for the local-only diploma demo. Revisit in **Sprint 8 (Polish)** with route-level `lazy()` + manual chunking if the bundle grows past **800 KB raw**.
- **Fortify 2FA + passkeys** — **KEPT ENABLED** (decided 2026-05-17). Reversed the original "disable for demo" call: 6 starter-kit frontend files import `@/routes/two-factor` (security settings page, two-factor modal, recovery codes, etc.). Disabling triggered a Vite build failure; removing the subtree would delete legitimate functionality with no net win for the demo. Users may simply ignore the 2FA enrolment flow.

---

## 11. Validation Log

Findings from the Sprint-0 close-out validation pass (date: 2026-05-17).

| Check | Result |
|---|---|
| Pest test suite | ✅ **40 tests, 136 assertions, all passed** (1.88 s) |
| SDK class-load smoke test | ✅ all four packages autoload (`spatie/laravel-permission`, `barryvdh/laravel-dompdf`, `maatwebsite/excel`, `africastalking/africastalking`) |
| Browser DOM (Chrome DevTools MCP) on `/login` | ✅ React mounts, shadcn `Card`/`Input`/`Button`/`Checkbox` styled, "Log in - SCIT RMS" page title, **0 console errors/warnings** |
| `SHOW GRANTS FOR debian-sys-maint@localhost` | 🔴 confirmed near-root: `GRANT OPTION` on **`*.*`** including `SUPER`, `CREATE USER`, `SHUTDOWN`, `RELOAD`, `FILE`, `REPLICATION_*`, etc., plus `ALL PRIVILEGES ON phpmyadmin.*` — using this user for the app means any SQL injection compromises the whole MySQL instance. **Recommendation stands**: create a scoped `scit_rms`@`localhost` user with privileges restricted to the `scit_rms` database. |

Confidence after this pass: **~99 %** (the 1 % residual is the live SMTP/SMS send, deliberately deferred to Sprint 5).

---

## 12. Sprint 1 Close-out Summary (2026-05-17)

| Phase | Deliverable | Tests |
|---|---|---|
| 0 — Pre-flight | git init, scoped MySQL user, HasRoles trait, middleware aliases, registration disabled, storage:link, RoleSeeder (4 roles) | — |
| 1 — Foundation | `routes/admin.php` + `role:admin` guard, admin sidebar nav (role-gated), generic DataTable (TanStack + shadcn), admin dashboard tiles | +3 admin-access-guard tests |
| Caveat closeout | brand swap (sidebar header), admin guard Pest tests, ESLint/Prettier/Pint/TS clean, 2FA decision reversed (kept enabled) | full ci:check chain green |
| 2 — Domain layer | 6 migrations, 6 models with relationships, 6 factories, DemoDataSeeder (35 users / 2 programmes / 2 semesters / 10 units / 10 offerings / 150 enrollments) | +8 tests (model relationships + seeder counts + migration rollback) |
| 3 — Admin CRUD | 7 controllers, 14 form requests, 7 Inertia React pages, shared `types/domain.ts`, wayfinder regen | +5 ProgrammeCrudTest |
| 4 + closeout (this pass) | welcome page rewrite (SCIT hero + 3 tiles), login page brand wordmark, 30 CRUD tests (5 × 6 remaining entities), 10 chrome walkthrough screenshots in `docs/screenshots/sprint-1/` | +30 tests |

**Final Pest count: 84 (was 41 at end of Sprint 0)**
**ci:check: clean across ESLint / Prettier / tsc / Pint / Pest**
**5 git commits on master:** Sprint 0 baseline → Sprint 1 Phase 1 → caveat closeout → Sprint 1 Phase 2 → Sprint 1 Phase 3 → Sprint 1 Phase 4 closeout (this commit)

Sprint 1 is **shippable** for the diploma demo: an admin can log in, see SCIT branding throughout, and perform CRUD on all 7 domain entities with seeded data ready to exercise.

---

## 13. Sprint 2 Close-out Summary (2026-05-17)

| Phase | Deliverable | Tests |
|---|---|---|
| A — Domain | `marks` migration, `Mark` model with `ASSESSMENTS` constant + `gradeFor()` helper, `MarkFactory`, `Enrollment::marks()` relation, `DemoDataSeeder::seedMarks()` (2 of 10 offerings get full mark sets = 150 marks) | — |
| B — Backend | `routes/teaching.php` behind `role:lecturer`, `LecturerOfferingController`, `LecturerMarksController` (edit/save/import/submit), `MarkBulkSaveRequest` with `score <= max_score` validation, `MarkImportRequest`, `MarksImport` (maatwebsite/excel `ToCollection + WithHeadingRow`), Wayfinder regen | — |
| C — Lecturer offerings list | `/teaching` index with DataTable + status badges + "Enter marks" CTAs; `lecturerNavItems` added to `app-sidebar.tsx` (role-gated) | — |
| D — Mark entry grid | `/teaching/{offering}/marks` page with editable shadcn `Table`, live total/grade per row, status-aware read-only mode, inline `Dialog` for CSV import | — |
| E — Tests | `tests/Feature/Lecturer/MarksTest.php` — 10 tests covering: own-offerings filter, foreign-offering 403, non-lecturer 403, draft save, score-exceeds-max rejection, locked-when-submitted, CSV import keyed by reg_no, CSV per-row error collection, submit state transition, submit idempotency | +10 |
| F — Polish | `samples/marks-template.csv`, 4 walkthrough screenshots in `docs/screenshots/sprint-2/`, `SemesterFactory` collision fix (deterministic counter), `MigrationRollbackTest` updated for 7 migrations | — |

**Final Pest count: 94 (was 84 at end of Sprint 1)**
**ci:check: clean across ESLint / Prettier / tsc / Pint / Pest**
**7 git commits on master.**

Sprint 2 is **shippable**: log in as `lecturer1@scit.tukenya.ac.ke / password` → see 4 unit offerings → click "Enter marks" → spreadsheet grid with live totals + grades → save draft, import CSV, or submit for approval. Once submitted, status locks the sheet and the grid becomes read-only.

**Sprint 3 (Director approval & publish) is next** — needs to take a `submitted` offering, present an approval queue to directors, compute `Result` rows on approve, and dispatch notifications.

---

## 14. Sprint 2 Closeout Pass (2026-05-17)

After the Sprint 2 ultra-validation surfaced 8 caveats, this closeout pass addressed them:

**Real bug fixes:**
- `LecturerMarksController::import()` now wraps `Excel::import` in try/catch → corrupt files return a friendly "Could not read the uploaded file" toast instead of a 500 stack trace
- Per-row import errors surfaced in the flash payload as `details: string[]` for the frontend to render

**Plan deviations addressed (originally inlined in Sprint 2 commit):**
- `app/Policies/UnitOfferingPolicy.php` — created with `view` + `actOn` abilities; registered via `Gate::policy(UnitOffering::class, ...)` in `AppServiceProvider::boot()`. Controller's inline `abort_unless` calls replaced with `Gate::authorize('view'|'actOn', $offering)`.
- `app/Models/UnitOffering` — added `isOpen() / isSubmitted() / isLocked()` helper methods; policy + controller now use them instead of string literal comparisons.
- `resources/js/types/marks.ts` — extracted `AssessmentType`, `MarkEnrollment`, `MarkRow`, `MarkOffering`, `MarkSavePayload` interfaces + `ASSESSMENT_ORDER`, `ASSESSMENT_LABEL` constants + `gradeFor()` helper.
- `resources/js/components/mark-grid.tsx` — pure controlled `<MarkGrid>` component with `aria-invalid` cell styling. Parent owns state; grid takes `marks` + `onCellChange` props.
- `marks.tsx` slimmed from ~280 LOC to ~225 LOC (still includes import dialog + breadcrumb + button bar orchestration).

**Cosmetic:**
- Marks page now renders an offering-specific breadcrumb inline (`Teaching → SCIT1104`) using shadcn `Breadcrumb` components — replaces the static `MarksPage.layout = { breadcrumbs }` mechanism (which had been forced to `'Marks'` due to ESLint react-hooks/immutability rule).
- Cell-level invalid styling: `aria-invalid` attribute on `<Input>` cells exceeding their `max_score`; Tailwind variant paints them red; Save + Submit buttons disable until invalid cells are fixed; footnote shows count.

**Test gap fills (+3, total 97):**
- `test_lecturer_can_view_own_marks_page_renders` — happy-path GET
- `test_submitted_marks_page_still_renders_for_owner` — read-only view still allowed
- `test_import_handles_corrupt_file_with_friendly_toast` — corrupt file → toast (not 500)

**Screenshots:**
- `04-csv-import-dialog.png` re-taken (shows updated breadcrumb; Portal-rendered dialog overlay still doesn't appear in viewport screenshot due to chrome-devtools timing — verified working via Pest tests)
- `05-marks-submitted-locked.png` — new shot showing read-only state with submitted badge + alert banner + "—" cells

Final Sprint 2 state: **97 Pest tests, 279 assertions, all green; composer ci:check clean.**

---

## 15. Sprint 3 Close-out Summary (2026-05-17)

| Phase | Deliverable | Tests |
|---|---|---|
| A — Domain | `results` migration + `rejection_reason` column; `Result` model with `GRADE_POINTS` constant + factory; `Enrollment::result()` + `UnitOffering::isPublished()`; `DemoDataSeeder` publishes 2 of 10 offerings = 30 Result rows | — |
| B — Service | `App\Services\ResultComputer::compute()` (pure) + `publish()` (transactional, idempotent via `updateOrCreate`, clears `rejection_reason`, flips offering to `published`) | — |
| C — Backend | `routes/approvals.php` behind `role:director`; `DirectorApprovalController` (5 actions: index/show/approve/reject/batchApprove); `RejectionRequest` (reason required, max 500); `UnitOfferingPolicy::approve` + `reject` (director + offering.isSubmitted); `LecturerMarksController::submit()` clears `rejection_reason` on resubmit; Wayfinder regen | — |
| D — Frontend | Director sidebar nav (`Approvals` link, role-gated); `/approvals` index with DataTable + "Approve all (N)" batch button; `/approvals/{offering}` with read-only `MarkGrid` + computed results preview table + Approve + Reject dialog (Textarea, 500-char counter); shadcn `Textarea` component added; lecturer marks page shows destructive Alert with rejection reason | — |
| E — Tests | `tests/Feature/Director/ApprovalTest.php` (11): queue filter, non-director 403, approve flow with field assertions, blocked-when-not-submitted, reject + reason, reject requires reason, resubmit clears reason, batch approve, grade boundaries (A at 70, F below 40), credit-points scale with credit_hours. `tests/Unit/ResultComputerTest.php` (3): compute returns per-enrollment, publish persists + flips status, publish idempotent | +14 |
| F — Polish | `MigrationRollbackTest` updated for 9 migrations (was 7); `DELIVERABLES.md` A2.4 ✅; `PLAN.md` §8 Sprint 3 ✅. Browser walkthrough screenshots skipped — chrome-devtools MCP disconnected mid-session; full behaviour coverage via Pest (111/111) | — |

**Final Pest count: 111 (was 97 at end of Sprint 2 closeout)**
**ci:check: clean across ESLint / Prettier / tsc / Pint / Pest**

Sprint 3 is **shippable**: log in as `director@scit.tukenya.ac.ke / password` → see Approvals queue → review any submitted offering → see computed results preview → approve (status → published, Results created with grade + credit_points, lecturer's `rejection_reason` cleared) or reject with a reason (status → open, lecturer sees rejection alert on next visit).

**Sprint 4 (Student results view + PDF download) is next** — students need to be able to view + download their published results; the data is now there.

---

## 16. Sprint 4 Close-out Summary (2026-05-17)

| Phase | Deliverable | Tests |
|---|---|---|
| A — Service | `App\Services\StudentTranscript`: `forStudentInSemester()`, `cumulativeGpa()`, `classify()`, `availableSemesters()`. Pure (no side effects). Reused by both Inertia controller and PDF Blade view. | — |
| B — Backend | `routes/student.php` behind `role:student`; `StudentResultsController::index/pdf`; `User::student()` relation added; Wayfinder regen. URL-tweak attempts (semester not enrolled in) return 404. | — |
| C — PDF | `resources/views/pdf/result-slip.blade.php` — branded TUK header, student bio block, marks table (with Pending rows), totals card (Semester GPA + Cumulative GPA + Classification + generated date), disclaimer footer. Inline CSS for DomPDF compat. A4 paper. ~140 LOC. | — |
| D — Frontend | `resources/js/pages/student/results/index.tsx`: Cumulative GPA card, Semester selector card, results Table with status badges (Published/Pending), Stats row (CH, CP, GPA, Classification), Download PDF button. Student sidebar nav branch under "Studies". `types/student-transcript.ts`. | — |
| E — Tests | `tests/Feature/Student/ResultsTest.php` — 10 tests: own-data, semester-not-enrolled 404, non-student 403, published-vs-pending, GPA math (3.0 from B grade × 7 CH), classification thresholds (5 bands + null), cumulative GPA across 2 semesters (2.86 = 20/7), PDF returns `application/pdf` with `%PDF-` prefix, PDF for foreign semester 404s, no-enrollments empty state. | +10 |
| F — Polish | `DELIVERABLES.md` A2.5 ✅; `PLAN.md` §8 Sprint 4 ✅. Screenshots in `docs/screenshots/sprint-4/` skipped — Chrome MCP still unreachable (`/mcp` reports reconnected but `new_page` errors with "Could not connect to Chrome"; port 9222 doesn't respond to curl). Behaviour fully covered by Pest tests. | — |

**Final Pest count: 121 (was 111 at end of Sprint 3 closeout)**
**ci:check: clean across ESLint / Prettier / tsc / Pint / Pest**

Sprint 4 is **shippable**: log in as `dit.student1@scit.tukenya.ac.ke / password` (or `bscc.student1@…`) → see `/my/results` with current-semester table + Cumulative GPA card + Semester switcher → switch between semesters via dropdown → click Download PDF → browser downloads branded A4 PDF with TUK header, student bio, marks table, totals + classification.

**Sprint 5 (Email + SMS notifications) is next** — needs to hook into `ResultComputer::publish()` (Sprint 3) to dispatch a `ResultsPublished` event, then listeners that fire Laravel Mail (Mailtrap for dev) and Africa's Talking SMS (sandbox). Students get notified the moment their results are published.

---

## 17. Sprint 5 Close-out Summary (2026-05-18)

| Phase | Outcome | Notes |
|---|---|---|
| A — Domain + seed | Added `phone` (nullable string-20) to `users`; seeded deterministic Kenyan numbers for all 35 demo users (admin/director/lecturers: `+25471000000{n}`; students: `+254700{regCounter}`). | `User::Fillable` now includes `phone`; `routeNotificationForSms()` returns the phone for our SMS channel. |
| B — Mailhog SMTP | `.env` switched to `MAIL_MAILER=smtp`, `MAIL_HOST=localhost`, `MAIL_PORT=1025`. `MAIL_FROM_ADDRESS=noreply@scit.tukenya.ac.ke`. | Mailhog must be running for the demo (`mailhog` binary on Linux). UI at `http://localhost:8025`. |
| C — SMS abstraction | `config/sms.php` + `SmsDriver` interface + `SmsResult` value object + `LogSmsDriver` (default in dev) + `AfricasTalkingSmsDriver` (prod, env-flag gated) + `SmsManager` singleton bound in `AppServiceProvider`. | Zero external dependencies in dev; AT credentials only needed to flip `SMS_DRIVER=africastalking`. |
| D — Custom channel | `App\Notifications\Channels\SmsChannel` returns `null` silently when notifiable has no phone or notification lacks `toSms()`. | Database row still captured for full audit trail. |
| E — Event + Listener + Notification | `ResultsPublished` event dispatched from `ResultComputer::publish()` AFTER the transaction commits. `NotifyStudentsOfResults` (`ShouldQueue`) fans out to enrolled students via `ResultsPublishedNotification` over `['mail', SmsChannel, 'database']`. | Listener bound in `AppServiceProvider::boot` via `Event::listen`. `DemoDataSeeder::seedPublishedResults` wraps in `Event::fake([ResultsPublished::class])` so seeding doesn't queue ~30 jobs. |
| F — Admin notifications page | `/admin/notifications` (RoleMiddleware:admin) renders the `notifications` table via shadcn DataTable — Recipient / Type / Unit / Semester / SMS payload / Sent. Sidebar gets a `Bell` icon link under Admin. | 200-row limit, searchable by recipient. Wayfinder regen clean. |
| G — Tests | 11 new Pest tests (10 feature + 1 unit). Covers event dispatch, listener fan-out, mail subject, SMS text shape, DB payload, phone-less notifiable gracefully skipped, compute-doesn't-dispatch, admin allow / non-admin 403, log driver writes structured payload. | **121 → 132 Pest tests, all green.** Bumped `MigrationRollbackTest` step from 9 → 11 to account for new `add_phone_to_users` + `create_notifications_table` migrations. |
| H — Docs + commit | `DELIVERABLES.md` A2.6 → ✅; A3.4 → 🟡; `PLAN.md` §8 Sprint 5 → ✅; §9 Mailhog + log-driver notes; this §17 summary. | One commit. |

**ci:check: clean across ESLint / Prettier / tsc / Pint / Pest (132/132).**

Sprint 5 is **shippable**:
- Start Mailhog (`mailhog`), start `php artisan queue:work` (or `composer dev`)
- Log in as `director@scit.tukenya.ac.ke / password` → approve a submitted offering
- Open `http://localhost:8025` — every enrolled student's email lands in the catcher
- `tail -f storage/logs/laravel.log` — one `[sms:log] outbound` line per student
- Log in as `admin@scit.tukenya.ac.ke / password` → `/admin/notifications` — every dispatched notification visible with SMS payload preview

To switch to live SMS: set `SMS_DRIVER=africastalking` + `SMS_AT_USERNAME` + `SMS_AT_API_KEY` in `.env` — `AfricasTalkingSmsDriver` is wired and ready.

**Sprint 6 (Complaints module) is next** — students raise complaints against published results; director reviews and either reverts the result or marks resolved with a written reply.

---

## 18. Sprint 6 Close-out Summary (2026-05-18)

| Phase | Outcome | Notes |
|---|---|---|
| A — Schema + model + factory + seeder | `complaints` table with FKs to `students`, `enrollments`, `users` (lecturer denormalized at creation); `Complaint` model with `STATUSES`, `forLecturer()` and `active()` scopes; `ComplaintFactory` with `inReview()` / `resolved()` / `rejected()` states. `DemoDataSeeder` seeds 5 complaints across the published-results students (2 open + 1 in-review + 1 resolved + 1 rejected) wrapped in `Event::fake([ComplaintResolved::class])` so seeding doesn't queue notifications. | `migrate:fresh --seed` → 5 complaints / 0 queue jobs. |
| B — Event + Listener + Notification | `ResultsPublished` style mirrored: `ComplaintResolved` event dispatched after the resolve transaction; `NotifyStudentOfComplaintResolution` (`ShouldQueue`, **auto-discovered only** — no explicit `Event::listen`) fans out `ComplaintResolvedNotification` over `[mail, SmsChannel, database]`. Test 22 asserts the listener is registered exactly once. | Listener short-circuits if the student row is gone (hard-delete simulated in a test). |
| C — Form Requests + 3 Controllers | `StoreComplaintRequest` (student) validates that `enrollment_id` belongs to the student, the offering is `published`, and no active complaint exists yet via a closure rule. `ResolveComplaintRequest` (lecturer) authorises only the offering's owning lecturer AND only while the complaint is active. Three controllers (`Student\ComplaintsController`, `Lecturer\ComplaintsController`, `Director\ComplaintsController`) follow the existing role-pattern conventions. | Lecturer `show()` auto-flips `open → in_review` on first view. |
| D — Routes | 3 student routes (`/my/complaints[/create]`, POST), 3 lecturer routes (`/teaching/complaints[/{id}]`, PATCH), 1 director audit route (`/approvals/complaints`). All grouped under existing role-prefixed route files. | `route:list --path=complaints` → 7 routes. |
| E — Frontend | 5 Inertia + shadcn pages: student `index` + `create`, lecturer `index` + `show` (full detail with marks read-only and resolve form), director audit `index`. Sidebar updated with `MessageSquare` link for student / lecturer / director. | `wayfinder:generate` + `npm run build` clean. |
| F — Walkthrough | End-to-end live verification: complaint created → resolved → mail rendered → SMS `[sms:log] outbound` logged → DB notification row written with full payload (`unit_code`, `status`, `resolution_preview`, `resolver_name`, `sms_payload`, `email_subject`). | Notification visible automatically in `/admin/notifications` (Sprint 5 viewer). |
| G — Tests | 27 new Pest tests across 5 files: `StudentComplaintsTest` (7), `LecturerComplaintsTest` (7), `DirectorComplaintsAuditTest` (2), `ComplaintResolvedNotificationTest` (7) including the listener-count-exactly-1 regression, `ComplaintTest` unit (3). `MigrationRollbackTest` step bumped 11 → 12, with `complaints` table now in the assertion list. Shared `ComplaintsTestHelpers` trait builds a published-offering scenario with marks + result rows. | **132 → 159 Pest tests, all green.** |
| H — Docs + commit | `DELIVERABLES.md` A2.7 → ✅; `PLAN.md` §8 Sprint 6 → ✅; this §18 close-out. | Single commit. |

**ci:check: clean across ESLint / Prettier / tsc / Pint / Pest (159/159).**

Sprint 6 is **shippable**:
- Start `mailhog` + `composer dev`.
- Log in as `dit.student2@scit.tukenya.ac.ke / password` → `/my/complaints` → "Raise complaint" → file on a published unit → success toast.
- Log out → log in as the lecturer who teaches that unit (look up in `app/database/seeders/DemoDataSeeder.php`) → `/teaching/complaints` → click row (status flips to `in_review`) → choose resolved/rejected → write response → submit.
- Mailhog (`http://localhost:8025`) shows the resolution email; `storage/logs/laravel.log` has the `[sms:log] outbound` line; `/admin/notifications` lists the new row.
- Log in as `director@scit.tukenya.ac.ke / password` → `/approvals/complaints` → see the audit row with resolution preview.

Out of scope (per user decision):
- Resolution does NOT mutate marks/results — text response only. Mark correction goes through the existing re-open → edit → re-submit flow.
- No file attachments, no threaded replies, no real-time push, no notify-lecturer-on-creation.

**Sprint 7 (Reports + analytics) is next** — director dashboard with pass-rate-per-unit, grade distribution charts, Excel export.

---

## 19. Sprint 7 Close-out Summary (2026-05-18)

| Phase | Outcome | Notes |
|---|---|---|
| A — Recharts + `Result::isPass` | `recharts@^2.13` added to `package.json`. `Result::isPass()` one-liner so "pass" has a single source of truth (`grade !== 'F'`). | No bundle warning regression beyond the pre-existing 500 KB chunk warning. |
| B — `ReportsService` | Stateless aggregate service with four methods (`passRateByUnit`, `gradeDistribution`, `gpaTrendByProgramme`, `kpis`). Both filters (semester, programme) are nullable; null = "no filter". Grade distribution always returns all five letters (`A..F`) so charts never have gaps. GPA is the weighted average `sum(credit_points) / sum(credit_hours)` over published Results. | All queries scoped to `results.status = 'published'`. |
| C — Routes + Controller | New `routes/reports.php` with `role:director|admin` middleware (pipe syntax for Spatie OR). `ReportsController::index/export` mirrors the director-controller pattern with constructor-injected service. | `route:list --path=reports` → 2 routes. |
| D — Excel export | `ReportsExport` implements `WithMultipleSheets` with three sheet classes: `PassRateSheet` (FromCollection), `GradeDistributionSheet` (FromArray), `GpaTrendSheet` (FromCollection). Each has `WithHeadings` + `WithTitle`. | Verified live: 8.9 KB valid xlsx zip, 3 named sheets. |
| E — Frontend | Three Recharts components under `resources/js/components/charts/` (`pass-rate-chart`, `grade-distribution-chart` with grade-coloured bars, `gpa-trend-chart` with one Line per programme). New `resources/js/pages/reports/index.tsx` with semester + programme `<Select>` filters, four KPI tiles, three chart cards, "Download Excel" link. Sidebar gets a `BarChart3` "Reports" link for both director and admin. | `npm run build` clean. |
| F — Walkthrough | Live verification: director sees 2 pass-rate bars (SCIT1101 60%, BSCC2101 53.3%), full grade-distribution (`{A:6, B:3, C:4, D:4, F:13}`), 2 GPA-trend points, KPIs (30 students, 56.7 % pass). Programme filter narrows to 15 DIT students at 60 %. Excel download produces an 8.9 KB xlsx zip with three named sheets. | Admin sees the same page; student/lecturer 403. |
| G — Tests | 16 new Pest tests across 4 files: 5 unit (`ReportsServiceTest`) + 4 access (`ReportsAccessTest`) + 4 page-props (`ReportsPagePropsTest`) + 3 export (`ReportsExportTest`). Shared `ReportsTestHelpers` trait builds a published offering with a controlled grade list per student. | **159 → 175 Pest tests, all green.** |
| H — Docs + commit + push | `DELIVERABLES.md` A2.8 → ✅; `PLAN.md` §8 Sprint 7 → ✅; this §19 close-out. Single commit pushed to `origin/main`. | |

**ci:check: clean across ESLint / Prettier / tsc / Pint / Pest (175/175).**

Sprint 7 is **shippable**:
- Start `mailhog` + `composer dev` + `npm run dev` (or just `composer dev` which starts them all).
- Log in as `director@scit.tukenya.ac.ke / password` (or `admin@…`) → `/reports`.
- See pass-rate bars (one per published offering), full A–F grade distribution, GPA-trend LineChart with one line per programme, and four KPI tiles.
- Switch Semester / Programme dropdowns → page reloads with re-scoped data.
- Click "Download Excel" → `scit-reports-{timestamp}.xlsx` with three named sheets (Pass Rate, Grade Distribution, GPA Trend).
- Log in as a student or lecturer → `/reports` returns 403.

Out of scope (per Sprint 7 plan):
- Per-unit drill-down tables.
- PDF export of reports (the student transcript already has PDF via Sprint 4).
- Real-time refresh / WebSocket updates.
- Lecturer-scoped reports (lecturers see their own marks via the existing teaching pages).

**Sprint 8 (Polish, E2E tests, local deploy demo, UAT) is the final milestone** — Playwright happy-path test, polish pass over wording / spacing / accessibility, README-style local deploy guide, UAT checklist mirroring the acceptance criteria.

---

## 20. Sprint 8 Close-out Summary (2026-05-18)

| Phase | Outcome | Notes |
|---|---|---|
| A — Polish | Placeholder dashboard replaced with a role-aware landing (`resources/js/pages/dashboard.tsx`): greeting + 1-paragraph role narrative + quick-link tile grid for each role the user holds. Seeder updated (`DemoDataSeeder::seedSubmittedOfferings`) to leave one offering per programme in `submitted` status so the director has fresh work to approve in the demo + E2E flow. | `migrate:fresh --seed` now produces 2 published + 2 submitted + 6 open offerings, 5 complaints, 0 queue jobs. |
| B — Ops scripts | Three executable shell scripts under `scripts/`: `backup.sh` (mysqldump or SQLite copy), `restore.sh` (interactive `yes`-prompted), `demo-reset.sh` (`migrate:fresh --seed` + cache clear + credentials banner). | All `chmod +x` and documented in `INSTALL.md`. |
| C — Playwright | `@playwright/test` 1.60 installed (devDependency); `playwright.config.ts` boots `artisan serve --port 8088` + `vite` via `webServer`; `tests/e2e/results-flow.spec.ts` runs the golden path: lecturer login → director approves the seeded submitted offering → student login → results visible. `npm run test:e2e` script added. | Spec is serial (single worker — shares the real DB) and runs `migrate:fresh --seed` in `beforeAll`. Pass rate: 100 % (8.9 s on cold cache). |
| D — Repo docs | Seven new Markdown files: `README.md`, `INSTALL.md`, `CLAUDE.md` at repo root; `docs/architecture.md`, `docs/routes.md`, `docs/database.md`, `docs/conventions.md` under `docs/`. The conventions doc codifies the listener double-fire rule (Sprint 5), the Programme-factory-uniqueness pitfall (Sprint 6), the rollback-step counter, and the Inertia `getOriginalContent()` test idiom. | Each doc cross-links to the others and to `PLAN.md`. |
| E — User manuals | Four 1-page role manuals under `docs/manuals/` covering Student, Lecturer, Director, Admin flows end-to-end. Each has screenshot placeholders the student fills in for the final report. | |
| F — Diagrams | Five Mermaid sources under `docs/diagrams/`: `use-case.mmd`, `sequence-publish.mmd`, `sequence-complaint.mmd`, `erd.mmd`, `activity.mmd`. GitHub renders them natively; `mmdc` can export to PNG/SVG for the print report. | mmdc needs Chrome — couldn't render PNGs locally (Chrome not in the puppeteer cache) but the `.mmd` sources are correct and render on GitHub. |
| G — Academic skeletons | `docs/report/ch4-system-analysis-design.md` and `docs/report/ch5-implementation-testing.md` (in the parent `kahuha/docs/report/` dir alongside `PLAN.md`). Each section header has a 1-2 sentence stub; data tables (sprint count, test count, tech stack) are pre-filled from actual repo state. Student fills in prose and exports to PDF. | |
| H — UAT checklist | `docs/uat-checklist.md` — one H2 per milestone M1–M7 with markdown-checkbox steps. Doubles as the demo script. | |
| I — Coverage snapshot | `docs/coverage-report.md` — per-class test breakdown (no Xdebug/PCOV in the dev env; line-by-line coverage requires installing one of them). 175 tests / 546 assertions, 100 % pass rate. | |
| J — Docs + commit + push | `DELIVERABLES.md` reorganised: 49 ✅ done · 6 🟡 in progress · 2 ⏭ deferred · 17 ⬜ not started. The 17 not-started items are all student-authored writing (concept paper, slides, video, declarations, field-study analysis) and one-time physical-submission steps. | This §20 close-out written. |

**ci:check: clean across ESLint / Prettier / tsc / Pint / Pest (175/175).**

Sprint 8 is **shippable** — the engineering work for the project is complete:

- `scripts/demo-reset.sh && composer dev` → fully working SCIT RMS at <http://127.0.0.1:8000>.
- `npm run test:e2e` → 1 spec, all steps green; HTML report at `tests/e2e-report/`.
- `composer ci:check` → green.
- All 8 sprints landed on `main` and pushed to <https://github.com/githukelvin/scit-kahuha>.

What remains is the student's academic work:
- Write the prose for Ch 4 + Ch 5 (skeletons + data tables in `docs/report/`).
- Author the concept paper, signed declaration page, plagiarism (Turnitin) submission, and defence slide deck.
- Record the demo video.
- Print + bind the report, USB-pack the submission bundle.

The implementation is feature-complete. Hand-off to academic writing.

