# Chapter 4 — System Analysis & Design

> Skeleton — Kahuha Kelvin Kahuha · SCIE/03397P/2020 · TUK SCIT
> Wired to the actual project artefacts (Mermaid sources under `scit-rms/docs/diagrams/`, schema dictionary under `scit-rms/docs/database.md`). Replace each italic stub with full prose.

## 4.1 Introduction

*One-paragraph reminder of the problem the proposal identified (manual mark sheets, lost results, no notification channel) and how the implemented system addresses it.*

## 4.2 System requirements

### 4.2.1 Functional requirements

The system must support seven major capabilities, mapped to milestones M1–M7 in `PLAN.md` §6:

| # | Capability | Roles | Acceptance |
|---|---|---|---|
| M1 | Role-based authentication | All | Login + reset + 403 for cross-role access |
| M2 | Lecturer marks entry + CSV/XLSX import | Lecturer | Save, validate, bulk import, submit for approval |
| M3 | Director approval workflow | Director | Approve → publish or reject with reason |
| M4 | Student results view + PDF transcript | Student | Per-semester table, cumulative GPA, branded PDF |
| M5 | Mail + SMS + database notifications | System | One notification per student per publish, audited |
| M6 | Complaints lifecycle | Student / Lecturer / Director | Raise → in-review → resolved/rejected with audit |
| M7 | Reports + analytics | Director, Admin | Pass-rate, grade distribution, GPA trend, Excel export |

### 4.2.2 Non-functional requirements

*Cover: response time targets, queue worker SLA (notifications dispatched within 5 s of publish), audit-log retention, browser support (modern Chromium + Firefox), accessibility (keyboard navigation on every form), test coverage target ≥70 % backend (achieved — 175 Pest tests).*

## 4.3 Use-case analysis

The four primary actors are Admin, Director, Lecturer, Student. The full use-case diagram lives at `scit-rms/docs/diagrams/use-case.mmd` (renders natively on GitHub or via `mmdc`).

Key use-cases per actor:

- **Admin**: master data CRUD (UC1–UC7), notifications audit (UC20), reports access (UC18–UC19).
- **Director**: approve/reject offerings (UC11–UC12), complaints audit (UC17), reports (UC18–UC19).
- **Lecturer**: enter and import marks (UC8–UC9), submit (UC10), resolve complaints (UC16).
- **Student**: view results (UC13), download transcript (UC14), raise complaint (UC15).

*Embed the rendered use-case PNG/SVG here in the final report.*

## 4.4 Database design

The system has eleven domain tables (excluding Laravel's own auth/queue/cache tables). The ERD source is at `scit-rms/docs/diagrams/erd.mmd` and the full table dictionary at `scit-rms/docs/database.md`.

### 4.4.1 Entity-relationship diagram

*Embed `erd.mmd` rendering here.*

### 4.4.2 Table dictionary (excerpt)

| Table | Purpose | Key columns |
|---|---|---|
| `users` | All accounts, regardless of role | id, name, email (unique), phone, password |
| `students` | 1:1 profile for users with the `student` role | id, user_id, programme_id, reg_no |
| `programmes` | Academic programmes (DIT, BSCC, …) | id, code (unique), type |
| `semesters` | Academic terms | id, name (Y1S1), academic_year, is_active |
| `units` | Programme-specific units | id, programme_id, code, credit_hours |
| `unit_offerings` | Unit instance for a semester + lecturer | id, unit_id, semester_id, lecturer_id, status |
| `enrollments` | Student × offering join | id, student_id, unit_offering_id |
| `marks` | Five assessment components per enrollment | id, enrollment_id, assessment_type, score |
| `results` | Persisted publish output (frozen at publish-time) | id, enrollment_id, total_score, grade, credit_points |
| `complaints` | Student-raised concerns on published results | id, student_id, enrollment_id, lecturer_id, status |
| `notifications` | Laravel notification audit | id (uuid), notifiable_id, type, data |

## 4.5 Process design

### 4.5.1 Mark-to-publish sequence

The flow from lecturer mark entry to published results notification is documented at `scit-rms/docs/diagrams/sequence-publish.mmd`. The critical steps:

1. Lecturer POSTs `/teaching/{offering}/submit` → status `submitted`.
2. Director POSTs `/approvals/{offering}/approve` → `ResultComputer::publish()` inside a DB transaction → status `published`.
3. After the transaction commits, `ResultsPublished::dispatch($offering)` is fired.
4. Laravel's auto-discovered `NotifyStudentsOfResults` listener (`ShouldQueue`) is pushed to the `jobs` table.
5. The queue worker invokes the listener; it loops over enrollments and calls `$user->notify(new ResultsPublishedNotification(...))`.
6. The notification's `via()` returns `['mail', SmsChannel::class, 'database']`. All three channels fire in parallel; the SMS channel routes via the `SmsManager` driver abstraction (log in dev, Africa's Talking in prod).

*Embed `sequence-publish.mmd` rendering here.*

### 4.5.2 Complaint resolution sequence

Documented at `scit-rms/docs/diagrams/sequence-complaint.mmd`. The state machine is `open → in_review → resolved | rejected`. Auto-transition from `open` → `in_review` happens on the lecturer's first GET of the complaint detail page, to surface that the lecturer is engaging with the complaint.

*Embed `sequence-complaint.mmd` rendering here.*

### 4.5.3 Activity diagram

Documented at `scit-rms/docs/diagrams/activity.mmd` — the full mark-to-publish lifecycle from lecturer log-in to student notification arrival.

*Embed `activity.mmd` rendering here.*

## 4.6 UI design

Ten primary screens (see `PLAN.md` §5):

1. Login / forgot password (Fortify)
2. Role-aware dashboard (Sprint 8)
3. Admin DataTable + edit Dialog (×7 entities)
4. Lecturer teaching index
5. Lecturer marks grid + CSV import
6. Director approvals list + detail Sheet
7. Student complaint form + history
8. Lecturer complaint queue + Sheet
9. Reports dashboard (3 Recharts + KPIs + Excel export)
10. Admin notifications audit

*Drop polished screenshots (`scit-rms/docs/screenshots/`) into the final report.*

## 4.7 Architecture overview

A six-layer architecture: **Browser → Inertia → Router → Middleware → Controller → Service → DB → Event → Listener → Notification (3 channels)**. Full narrative at `scit-rms/docs/architecture.md`.

Key design choices:

- **Stateless services** (`ResultComputer`, `StudentTranscript`, `ReportsService`) make domain logic testable without HTTP.
- **Queued listeners** prevent publish operations from blocking on slow channels (SMTP, AT API).
- **Auto-discovered listeners** (typehint-driven) reduce wiring errors — but introduce a double-fire pitfall if you also register them explicitly (the Sprint 5 defect, now caught by a regression test).
- **Driver abstraction for SMS** (`SmsDriver` interface + `SmsManager` facade) makes dev → prod switching a one-env-var change.

## 4.8 Summary

*One-paragraph bridge to Chapter 5.*
