# SCIT Results Management System

> Diploma project — Kahuha Kelvin Kahuha (SCIE/03397P/2020)
> School of Computing & Information Technology, The Technical University of Kenya
> Supervisors: Mr. Muchiri & Mr. Kapkiyai

A web application that digitises the SCIT marks-to-results pipeline: lecturers enter and submit marks, the director approves and publishes them, students view their grades and a branded PDF transcript, and the system automatically emails + SMSes every affected student. Complaints can be raised against published results and resolved by the unit's lecturer with director oversight. A reports dashboard surfaces pass rates, grade distribution and programme GPA trend with an Excel export.

## Two-minute demo

```bash
git clone https://github.com/githukelvin/scit-kahuha.git
cd scit-kahuha
cp .env.example .env

composer install
npm ci

# Mailhog must be reachable on localhost:1025 (UI on :8025) for the email side
# of the notifications demo. Install via your package manager or skip — the
# database notification rows still record the dispatch.

scripts/demo-reset.sh    # migrates fresh, seeds 30 students + 2 published + 2 submitted offerings + 5 complaints
composer dev             # starts artisan serve, vite, queue:listen, log tail (concurrently)

# Visit http://127.0.0.1:8000 and log in with any of the credentials below.
```

## Demo credentials

| Role | Email | Password |
|---|---|---|
| Admin | `admin@scit.tukenya.ac.ke` | `password` |
| Director | `director@scit.tukenya.ac.ke` | `password` |
| Lecturer | `lecturer1@scit.tukenya.ac.ke` (also `lecturer2@…`, `lecturer3@…`) | `password` |
| Student (DIT) | `dit.student1@scit.tukenya.ac.ke` (and `dit.student2..15@…`) | `password` |
| Student (BSCC) | `bscc.student1@scit.tukenya.ac.ke` (and `bscc.student2..15@…`) | `password` |

## What each role does

- **Admin** — manages programmes, semesters, units, users, students, unit offerings and enrollments. Audits every dispatched notification at `/admin/notifications`. Co-owns the analytics dashboard at `/reports`.
- **Director** — reviews submitted offerings at `/approvals`, approves or rejects them, audits all complaints at `/approvals/complaints`, and owns the analytics dashboard.
- **Lecturer** — enters marks per assigned offering at `/teaching`, supports CSV/XLSX import, submits the offering when ready, and responds to student complaints at `/teaching/complaints`.
- **Student** — views their results per semester at `/my/results`, downloads a branded TUK/SCIT PDF transcript, and raises complaints at `/my/complaints` against published units.

## Documentation map

- [`INSTALL.md`](INSTALL.md) — local setup, MySQL/SQLite, Mailhog, queue worker.
- [`CLAUDE.md`](CLAUDE.md) — context for future AI sessions.
- [`docs/PLAN.md`](docs/PLAN.md) — the implementation plan with §12–§20 sprint close-out summaries.
- [`docs/DELIVERABLES.md`](docs/DELIVERABLES.md) — the master deliverables checklist.
- [`docs/architecture.md`](docs/architecture.md) — request flow, services, notification pipeline.
- [`docs/routes.md`](docs/routes.md) — full route catalogue (grouped by role).
- [`docs/database.md`](docs/database.md) — schema reference + ERD.
- [`docs/conventions.md`](docs/conventions.md) — code style, naming, gotchas.
- [`docs/uat-checklist.md`](docs/uat-checklist.md) — manual acceptance checklist (M1–M7).
- [`docs/coverage-report.md`](docs/coverage-report.md) — latest Pest coverage snapshot.
- [`docs/manuals/`](docs/manuals/) — user manuals (one per role).
- [`docs/diagrams/`](docs/diagrams/) — Mermaid sources for use-case, sequence, ERD, activity.
- [`docs/report/`](docs/report/) — academic-report Ch 4 + Ch 5 Markdown skeletons.
- [`docs/screenshots/`](docs/screenshots/) — per-sprint UI captures.

## Tests

```bash
composer ci:check            # ESLint + Prettier + tsc + Pint + 175 Pest tests
npm run test:e2e             # 1 Playwright golden-path spec (requires Mailhog + a clean DB)
php artisan test --coverage  # requires Xdebug or PCOV; see docs/coverage-report.md
```

## Tech stack

PHP 8.4 · Laravel 13.9 · Spatie Permission · Laravel Fortify · Pest · maatwebsite/excel · dompdf · Africa's Talking SDK · React 19 · TypeScript · Inertia 3 · Tailwind v4 · shadcn/ui · Wayfinder · recharts · Playwright.

## License

This project is coursework for TUK SCIT and is not released under an open-source licence. All rights reserved by the author.
