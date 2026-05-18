# Chapter 5 — Implementation, Testing & Conclusion

> Skeleton — Kahuha Kelvin Kahuha · SCIE/03397P/2020 · TUK SCIT
> Data tables pre-filled from the actual repo state. Replace italic stubs with prose.

## 5.1 Implementation tools and technologies

### 5.1.1 Tech stack

| Layer | Technology | Version |
|---|---|---|
| Runtime | PHP | 8.4 |
| Framework | Laravel | 13.9 |
| Auth | Laravel Fortify + Spatie Permission | latest |
| Database | MySQL | 8.0 |
| Queue | Laravel `database` driver | built-in |
| Mail catcher (dev) | Mailhog | latest |
| SMS gateway | Africa's Talking SDK | v3 |
| Excel | maatwebsite/excel | 3.1 |
| PDF | barryvdh/laravel-dompdf | latest |
| Testing (PHP) | Pest | 3.x |
| Frontend runtime | React | 19 |
| Frontend type system | TypeScript | 5.x |
| Frontend bridge | Inertia.js | 3 |
| Styling | Tailwind CSS | 4 |
| Component kit | shadcn/ui | 26 components |
| Typed routes | Laravel Wayfinder | 0.1.14 |
| Charts | Recharts | 2.13 |
| E2E testing | Playwright | latest |
| VCS | Git + GitHub | — |

### 5.1.2 Repository structure

The codebase lives at <https://github.com/githukelvin/scit-kahuha>. The repository layout overview is at `scit-rms/CLAUDE.md` §"Repository layout".

## 5.2 Implementation methodology

The system was built in **nine sprints** (Sprint 0 through Sprint 8). Each sprint produced a working, demoable slice and was committed under one focused git commit.

### 5.2.1 Sprint history

| Sprint | Deliverable | Status |
|---|---|---|
| 0 | Laravel + React/Inertia + shadcn + spatie + base layout + CI | ✅ |
| 1 | Admin CRUD (programmes, units, semesters, users, students, offerings, enrollments) | ✅ |
| 2 | Lecturer marks entry + CSV/XLSX import + submit workflow | ✅ |
| 3 | Director approve/reject + result computation + publish | ✅ |
| 4 | Student results page + branded PDF transcript (dompdf) | ✅ |
| 5 | Email + SMS + database notifications (Mailhog + log-SMS driver, AT-ready in prod) | ✅ |
| 6 | Complaints module (student raise / lecturer resolve / director audit) | ✅ |
| 7 | Reports + analytics dashboard (Recharts) + Excel export | ✅ |
| 8 | Polish, E2E test, docs, manuals, diagrams, UAT, scripts | ✅ |

*Per-sprint close-out narratives are in `PLAN.md` §12-§20.*

### 5.2.2 Project metrics

| Metric | Count |
|---|---|
| Sprints completed | 9 |
| Git commits on `main` | 15+ |
| Pest tests (Unit + Feature) | 175 |
| Playwright E2E tests | 1 |
| Distinct routes | ~80 (incl. Fortify auth + role groups) |
| Domain tables | 11 |
| Inertia pages | 25+ |
| Lines of PHP (app/, excluding vendor) | ~6 000 |
| Lines of TypeScript (resources/js, excluding generated) | ~5 000 |

## 5.3 Testing approach

### 5.3.1 Test pyramid

| Tier | Tool | Count | Purpose |
|---|---|---|---|
| Unit | Pest | ~20 | Models, services, value calculations |
| Feature (HTTP) | Pest | ~155 | Route × role matrix, full workflows |
| End-to-end | Playwright | 1 | Golden-path mark-to-publish |
| Manual UAT | Markdown checklist | M1–M7 | Demo-day verification |

The full coverage snapshot is at `scit-rms/docs/coverage-report.md`.

### 5.3.2 CI gates

Every commit must pass `composer ci:check`, which runs:

1. **ESLint** (TypeScript / React lint).
2. **Prettier** (frontend formatting).
3. **tsc** (TypeScript type check, `--noEmit`).
4. **Pint** (Laravel coding-style auto-fixer in `--test` mode).
5. **Pest** (entire 175-test suite).

A single red light blocks the commit. This was enforced through every sprint.

### 5.3.3 Notable bugs caught and fixed

- **Sprint 5 listener double-fire** — caught during validation pass: explicit `Event::listen` + Laravel auto-discovery registered the same listener twice. Fixed in `e71f3b8`; regression test `test_listener_is_registered_exactly_once` added in Sprint 6.
- **Sprint 6 factory chain Faker exhaustion** — `ProgrammeFactory` only generates 5 unique codes; share parent entities across factory calls. Documented in `docs/conventions.md` gotcha #2.

## 5.4 Deployment

### 5.4.1 Local setup

Full instructions at `scit-rms/INSTALL.md`. Two-line summary:

```bash
scripts/demo-reset.sh   # migrate:fresh + seed + cache clear
composer dev            # artisan serve + vite + queue:listen + log tail
```

### 5.4.2 Demo credentials

| Role | Email | Password |
|---|---|---|
| Admin | `admin@scit.tukenya.ac.ke` | `password` |
| Director | `director@scit.tukenya.ac.ke` | `password` |
| Lecturer | `lecturer1@scit.tukenya.ac.ke` (and 2, 3) | `password` |
| Student | `dit.student1..15@…`, `bscc.student1..15@…` | `password` |

### 5.4.3 Operational scripts

`scripts/backup.sh`, `scripts/restore.sh`, `scripts/demo-reset.sh` — fully documented in `INSTALL.md` §"Ops scripts".

## 5.5 Limitations and future work

### 5.5.1 Known limitations

- **Local-only deployment**: the system is designed for a single dev machine with Mailhog. Cloud deployment, supervisor unit, real Mailtrap / SES wiring, and DNS / TLS hardening are out of scope (per `PLAN.md` §9).
- **No frontend component tests**: the Pest backend suite covers the controllers + services thoroughly; Vitest + RTL coverage of React components was deferred.
- **No real Africa's Talking send**: the driver is wired and code-tested, but no live SMS has been dispatched through it.
- **Single director / single school**: hard-coded to TUK SCIT branding. A multi-school deployment would need a `schools` table and per-school theming.

### 5.5.2 Future work

- **Real-time push** via Laravel Echo (Pusher / Reverb) — student sees results land without refreshing.
- **Bulk enrollment CSV** — admins currently enrol one student at a time per offering.
- **Lecturer-scoped reports** — `/reports` is director / admin only; a lecturer's own pass-rate page would be a small additional view.
- **Mark-correction workflow** post-publish — currently requires admin to re-open the offering manually. A formal "request correction" path from the complaints resolution screen would close the loop.
- **PDF report exports** alongside the Excel ones, for archival.
- **Audit log table** for every status-changing action (publish, reject, complaint resolve) — currently inferable from `created_at` + `resolved_at` timestamps but not enumerable.

## 5.6 Conclusion

*One- to two-paragraph summary tying the implementation back to the proposal objectives. Highlight: 175 Pest tests passing, 9 sprints shipped on schedule, all M1–M7 acceptance criteria met, full Mermaid documentation, role-aware UI, queueable notifications. Note that the codebase is pushed to GitHub for the supervisor's review.*

## References

- `PLAN.md` — full sprint plan and close-out summaries.
- `DELIVERABLES.md` — deliverable checklist (status legend ✅ / 🟡 / ⬜).
- `scit-rms/README.md`, `scit-rms/INSTALL.md`, `scit-rms/CLAUDE.md` — repo documentation.
- Laravel 13 docs, React 19 docs, Inertia 3 docs, Spatie Permission docs, maatwebsite/excel docs.
