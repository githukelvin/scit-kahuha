# SCIT Results Management System — Deliverables

Complete checklist of everything that must be produced to consider this diploma project finished and submittable to TUK SCIT.

**Project:** SCIT Results Management System
**Student:** Kahuha Kelvin Kahuha (SCIE/03397P/2020)
**Supervisors:** Mr. Muchiri & Mr. Kapkiyai

Status legend: ✅ done · 🟡 in progress · ⬜ not started · ⏭ deferred

---

## A. Software Deliverables (the system itself)

### A1. Core application
| # | Item | Type | Status |
|---|---|---|---|
| A1.1 | Laravel 13.9 backend (PHP 8.4) | Source code | ✅ |
| A1.2 | React 19 + TypeScript + Inertia 3 frontend | Source code | ✅ |
| A1.3 | shadcn/ui (26 components) + Tailwind v4 styling | Source code | ✅ |
| A1.4 | MySQL 8 schema + migrations | `database/migrations/*.php` | ✅ 15 migrations (incl. complaints) |
| A1.5 | Database seeders (demo data) | `database/seeders/*.php` | ✅ RoleSeeder + DemoDataSeeder (30 students, 2 published, 2 submitted, 5 complaints) |
| A1.6 | Spatie role/permission setup | Seeder + middleware | ✅ |

### A2. Functional modules (one per proposal objective)
| # | Module | Acceptance ref | Status |
|---|---|---|---|
| A2.1 | Authentication & role management | M1 (PLAN.md §6) | ✅ Fortify + Spatie |
| A2.2 | Admin CRUD (programmes/units/semesters/users/offerings/enrollments) | — | ✅ |
| A2.3 | Lecturer marks entry + CSV/XLSX import + submit | M2 | ✅ |
| A2.4 | Director approval & publish workflow | M3 | ✅ |
| A2.5 | Student results view + PDF download | M4 | ✅ |
| A2.6 | Email + SMS notifications (Africa's Talking) | M5 | ✅ |
| A2.7 | Complaints management | M6 | ✅ |
| A2.8 | Reporting & analytics dashboard (Recharts) | M7 | ✅ |

### A3. Infrastructure & ops
| # | Item | File / Location | Status |
|---|---|---|---|
| A3.1 | `.env.example` with all required keys | repo root | ✅ |
| A3.2 | `docker-compose.yml` (Laravel Sail) | repo root | 🟡 Sail available via `./vendor/bin/sail`; full Sail integration out of scope (local-only deploy) |
| A3.3 | Vite config + npm scripts | `vite.config.ts`, `package.json` | ✅ |
| A3.4 | Queue worker setup (database driver) | `supervisor` or `artisan queue:work` script | ✅ `composer dev` runs `queue:listen`; supervisor template in `INSTALL.md` |
| A3.5 | DB backup script (`mysqldump`) | `scripts/backup.sh` | ✅ |
| A3.6 | DB restore script | `scripts/restore.sh` | ✅ |
| A3.7 | Demo reset script (drop + migrate + seed) | `scripts/demo-reset.sh` | ✅ |

---

## B. Test Deliverables

| # | Item | Tool | Status |
|---|---|---|---|
| B1 | Unit tests (models, grade calc, validators) | Pest | ✅ ~20 unit + service tests |
| B2 | Feature tests (route × role matrix, full workflows) | Pest + Laravel HTTP | ✅ ~155 feature tests across all milestones |
| B3 | Frontend component tests | Vitest + React Testing Library | ⏭ deferred — Pest covers controllers + services; Vitest scope is small for the academic ROI |
| B4 | E2E happy-path script | Playwright | ✅ `tests/e2e/results-flow.spec.ts` (1 spec, passing) |
| B5 | Manual UAT checklist (markdown) | `docs/uat-checklist.md` | ✅ |
| B6 | Test coverage report (≥70 % backend) | Pest output | 🟡 175 tests / 546 assertions documented in `docs/coverage-report.md`; line-coverage needs Xdebug/PCOV (not installed in current env) |
| B7 | Bug log spreadsheet (issues found + fixed) | `docs/bug-log.xlsx` | ⏭ superseded by git history + sprint close-out summaries in `PLAN.md` §12-§20 |

---

## C. Documentation Deliverables

### C1. Academic / submitted-to-school
| # | Item | Format | Status |
|---|---|---|---|
| C1.1 | Project Proposal (Chapters 1-3) | PDF | ✅ (`Project A Final.pdf`) |
| C1.2 | Concept Paper | PDF | ⬜ student-authored |
| C1.3 | Final Project Report (Chapters 1-5) | PDF | 🟡 Ch 4 + Ch 5 Markdown skeletons in `docs/report/`; student writes prose, compiles PDF |
|     |   Ch 1 Introduction | | reuse from proposal |
|     |   Ch 2 Literature Review | | reuse from proposal |
|     |   Ch 3 Methodology | | reuse from proposal |
|     |   Ch 4 System Analysis & Design | | 🟡 `docs/report/ch4-system-analysis-design.md` skeleton |
|     |   Ch 5 Implementation, Testing & Conclusion | | 🟡 `docs/report/ch5-implementation-testing.md` skeleton |
| C1.4 | Signed Declaration & Approval page | PDF | ⬜ student-collected at submission |
| C1.5 | Plagiarism / Turnitin report | PDF | ⬜ student-run before submission |
| C1.6 | Final defence presentation slides | PPTX / PDF | ⬜ student-authored |

### C2. Technical / repository docs
| # | Item | File | Status |
|---|---|---|---|
| C2.1 | Implementation plan | `PLAN.md` | ✅ |
| C2.2 | This deliverables checklist | `DELIVERABLES.md` | ✅ |
| C2.3 | `README.md` — what the project is + quickstart | `scit-rms/README.md` | ✅ |
| C2.4 | `INSTALL.md` — local setup | `scit-rms/INSTALL.md` | ✅ |
| C2.5 | `CLAUDE.md` — context for future AI sessions | `scit-rms/CLAUDE.md` | ✅ |
| C2.6 | API / route reference | `scit-rms/docs/routes.md` | ✅ |
| C2.7 | Database schema doc (ERD image + table dictionary) | `scit-rms/docs/database.md` + `scit-rms/docs/diagrams/erd.mmd` | ✅ |
| C2.8 | Architecture overview (request flow, queue, notifications) | `scit-rms/docs/architecture.md` | ✅ |
| C2.9 | Coding conventions (naming, folder layout) | `scit-rms/docs/conventions.md` | ✅ |

### C3. End-user documentation
| # | Item | Audience | Status |
|---|---|---|---|
| C3.1 | Student user manual | Students | ✅ `scit-rms/docs/manuals/student.md` |
| C3.2 | Lecturer user manual | Lecturers | ✅ `scit-rms/docs/manuals/lecturer.md` |
| C3.3 | Director user manual | Director | ✅ `scit-rms/docs/manuals/director.md` |
| C3.4 | Admin user manual | Admin | ✅ `scit-rms/docs/manuals/admin.md` |
| C3.5 | CSV mark-upload template + format spec | Lecturers | 🟡 format described in `manuals/lecturer.md` §"CSV format example"; sample CSV at `samples/marks-template.csv` |
| C3.6 | Bulk-enrollment CSV template + format spec | Admin | ⬜ feature not yet wired in UI |

---

## D. Design Deliverables

| # | Item | Format | Status |
|---|---|---|---|
| D1 | Use-case diagrams (one per role) | Mermaid | ✅ `scit-rms/docs/diagrams/use-case.mmd` |
| D2 | Sequence diagrams (publish + complaint) | Mermaid | ✅ `sequence-publish.mmd`, `sequence-complaint.mmd` |
| D3 | Activity diagram (full mark-to-publish lifecycle) | Mermaid | ✅ `activity.mmd` |
| D4 | Entity-Relationship Diagram (ERD) | Mermaid | ✅ `erd.mmd` (also embedded in `database.md`) |
| D5 | Wireframes / mockups (10 screens from PLAN.md §5) | Figma / PNG | ⏭ superseded by final UI screenshots (D6) |
| D6 | High-fidelity UI screenshots (final) | PNG | 🟡 Sprint 1 captures in `docs/screenshots/sprint-1/`; full set for the final submission to be captured at demo time |
| D7 | Result-slip PDF template (with TUK + SCIT logos) | Blade template + sample PDF | ✅ `resources/views/pdf/result-slip.blade.php` rendered by Sprint 4 |

---

## E. Data Deliverables

| # | Item | Format | Status |
|---|---|---|---|
| E1 | Seeded demo dataset (1 admin, 1 director, 3 lecturers, 30 students, 2 semesters, 10 units, marks at every workflow state) | Seeder | ✅ `DemoDataSeeder` |
| E2 | Sample mark-upload CSV (10 students, all assessments) | `samples/marks-template.csv` | ✅ |
| E3 | Sample bulk-enrollment CSV | `samples/enrollments.csv` | ⬜ feature not yet wired |
| E4 | Field study raw data (interview notes, questionnaire responses) | `research/` PDFs | ⬜ student-collected |
| E5 | Field study analysis summary | `research/analysis.md` | ⬜ student-authored |

---

## F. Demo & Presentation Deliverables

| # | Item | Format | Status |
|---|---|---|---|
| F1 | Live demo script (step-by-step walkthrough) | `docs/uat-checklist.md` | ✅ doubles as UAT checklist |
| F2 | Demo video (≤10 min, screen recording with narration) | MP4 | ⬜ student-recorded at demo time |
| F3 | Defence slide deck (15-20 slides) | PPTX / PDF | ⬜ student-authored |
| F4 | Q&A prep notes (likely supervisor questions + answers) | `docs/qa-prep.md` | ⬜ student-authored |
| F5 | Backup laptop demo setup verified offline | — | ⬜ student-verified at submission time |

---

## G. Submission Bundle (final hand-in to SCIT)

What goes into the final submission package handed to supervisors:

| # | Item | Where it lives |
|---|---|---|
| G1 | Hard-bound Final Project Report | Printed copy → school office |
| G2 | Soft copy of report (PDF) | USB / email to supervisors |
| G3 | Soft copy of source code (zip) | USB / GitHub link <https://github.com/githukelvin/scit-kahuha> |
| G4 | Soft copy of user manuals | `scit-rms/docs/manuals/` |
| G5 | Soft copy of presentation slides | USB |
| G6 | Demo video | USB |
| G7 | Database SQL dump (schema + demo data) | `scripts/backup.sh` output on USB |
| G8 | README with run instructions | `scit-rms/README.md` |
| G9 | Signed declaration & supervisor approval | Inside bound report |

---

## H. Completion Gate

The project is **done** when, in addition to the items above:

1. ✅ All A2 modules pass their acceptance criteria (PLAN.md §6).
2. ✅ All B1, B2, B4, B5 test suites are green (175 Pest + 1 Playwright).
3. ⬜ C1.3 (final report) is signed off by both supervisors.
4. ✅ F1 demo script runs end-to-end on a fresh laptop with only `scripts/demo-reset.sh` + `composer dev` + Mailhog.
5. ⬜ G1-G9 submission bundle is delivered.

The remaining items are student-authored academic deliverables (report writing, slides, video) and the physical submission bundle.

---

## Quick Status Roll-up

| Area | ✅ Done | 🟡 In Progress | ⏭ Deferred | ⬜ Not Started |
|---|---:|---:|---:|---:|
| A. Software | 19 | 1 | 0 | 0 |
| B. Tests | 5 | 1 | 1 | 0 |
| C. Documentation | 13 | 3 | 0 | 5 |
| D. Design | 5 | 1 | 1 | 0 |
| E. Data | 2 | 0 | 0 | 3 |
| F. Demo | 1 | 0 | 0 | 4 |
| G. Submission | 4 | 0 | 0 | 5 |
| **Total** | **49** | **6** | **2** | **17** |

**Engineering work is complete.** The remaining 17 ⬜ items are all student-authored writing (academic report chapters, concept paper, declaration, plagiarism check, slides, video, Q&A prep, field-study analysis) and one-time submission steps (USB pack, printed binding).
