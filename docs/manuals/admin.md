# Admin user manual

As the administrator you own the academic master data and watch the notification audit log. Every CRUD page is a shadcn DataTable with search, sort and pagination.

## 1. Log in

Sign in with `admin@scit.tukenya.ac.ke` (or your assigned admin email). The dashboard lists your administration tasks.

> Screenshot placeholder: dashboard-admin.png

## 2. Programmes

`/admin/programmes` — DIT, BSCC, and any other academic programmes.

Fields: code (unique, e.g. `DIT`), name, type (`diploma` / `btech`), duration in semesters.

Programmes are referenced by Students and Units; deleting one cascades through both.

## 3. Semesters

`/admin/semesters` — academic terms.

Fields: name (e.g. `Y1S2`), academic year (e.g. `2024/2025`), start/end dates, `is_active` flag. Only one semester should be active at a time — the rest of the UI defaults to the active term.

## 4. Units

`/admin/units` — programme-specific units.

Fields: programme, code (unique e.g. `SCIT1101`), name, credit hours. Used by Unit Offerings.

## 5. Users

`/admin/users` — every account, regardless of role.

You can:
- Create a user (name, email, phone, password).
- Assign one or more roles (admin, lecturer, director, student).
- Disable a user (sets `email_verified_at` to null — they can't log in until reverified).

A user becomes a student by also creating a Student row (next page).

## 6. Students

`/admin/students` — Student profile rows. One per student user.

Fields: linked user, registration number (e.g. `SCIE/00001P/2024`), programme, current semester, year admitted.

## 7. Unit Offerings

`/admin/unit-offerings` — a unit instantiated for a specific semester + lecturer.

Fields: unit, semester, lecturer (from users with the `lecturer` role), status (`open` by default).

This is the row a lecturer sees on `/teaching`. Without an offering, a lecturer has nothing to mark.

## 8. Enrollments

`/admin/enrollments` — student × unit-offering rows.

Bulk enrolment is supported via the unit-offerings page (link a programme's cohort to an offering in one click), but per-row CRUD is also available here.

## 9. Notifications audit

`/admin/notifications` — read-only DataTable of every email / SMS / database notification ever dispatched.

Columns: recipient (name + email + phone), notification type, unit code, semester, SMS payload preview, sent timestamp.

Use this when a student claims they didn't receive an email — the row appears here whether or not the SMTP delivery succeeded.

> Screenshot placeholder: notifications-audit.png

## 10. Reports

Admin shares the **Reports** dashboard with the director (`/reports`). Same filters, same charts, same Excel export.

## FAQ

**Why can't I delete a student that has results?**
Cascading delete is configured but removing real students-with-results is hazardous. Disable the user (clear `email_verified_at`) instead.

**A user can't log in.**
Check `email_verified_at` is set. If they completed the verification email, that field is non-null. If it's null, resend the verification email from `/admin/users/{id}/edit`.

**The notifications viewer is empty after a publish.**
Confirm `php artisan queue:listen` is running. Notifications are dispatched via the queue; without a worker, jobs queue up in the `jobs` table but never produce notification rows.
