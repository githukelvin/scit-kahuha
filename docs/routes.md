# Route catalogue

Generated from `php artisan route:list --json`. Grouped by role / area. Re-generate at any time with that command.

## Public

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/` | `home` | `welcome` page |
| GET | `up` | — | health check |

## Auth (Fortify)

| Method | URI | Name |
|---|---|---|
| GET | `login` | `login` |
| POST | `login` | `login.store` |
| POST | `logout` | `logout` |
| GET | `forgot-password` | `password.request` |
| POST | `forgot-password` | `password.email` |
| GET | `reset-password/{token}` | `password.reset` |
| POST | `reset-password` | `password.update` |
| GET | `email/verify` | `verification.notice` |
| GET | `email/verify/{id}/{hash}` | `verification.verify` |
| POST | `email/verification-notification` | `verification.send` |
| GET | `two-factor-challenge` | `two-factor.login` |
| POST | `two-factor-challenge` | `two-factor.login.store` |
| GET | `user/confirm-password` | `password.confirm` |
| POST | `user/two-factor-authentication` | `two-factor.enable` |
| DELETE | `user/two-factor-authentication` | `two-factor.disable` |

## Authenticated common

| Method | URI | Name |
|---|---|---|
| GET | `dashboard` | `dashboard` |
| GET | `settings/profile` | `profile.edit` |
| PATCH | `settings/profile` | `profile.update` |
| DELETE | `settings/profile` | `profile.destroy` |
| PUT | `settings/password` | `user-password.update` |
| GET | `settings/security` | `security.edit` |
| GET | `settings/appearance` | `appearance.edit` |

## Admin (`role:admin`)

| Method | URI | Name |
|---|---|---|
| GET | `admin` | `admin.dashboard` |
| GET | `admin/programmes` | `admin.programmes.index` |
| POST/PUT/PATCH/DELETE | `admin/programmes[/{programme}]` | `admin.programmes.{store,update,destroy}` |
| GET/POST/PUT/PATCH/DELETE | `admin/units[/{unit}]` | `admin.units.*` |
| GET/POST/PUT/PATCH/DELETE | `admin/semesters[/{semester}]` | `admin.semesters.*` |
| GET/POST/PUT/PATCH/DELETE | `admin/users[/{user}]` | `admin.users.*` |
| GET/POST/PUT/PATCH/DELETE | `admin/students[/{student}]` | `admin.students.*` |
| GET/POST/PUT/PATCH/DELETE | `admin/unit-offerings[/{unit_offering}]` | `admin.unit-offerings.*` |
| GET/POST/PUT/PATCH/DELETE | `admin/enrollments[/{enrollment}]` | `admin.enrollments.*` |
| GET | `admin/notifications` | `admin.notifications.index` |

## Lecturer (`role:lecturer`)

| Method | URI | Name |
|---|---|---|
| GET | `teaching` | `teaching.index` |
| GET | `teaching/{offering}/marks` | `teaching.marks.edit` |
| POST | `teaching/{offering}/marks` | `teaching.marks.save` |
| POST | `teaching/{offering}/marks/import` | `teaching.marks.import` |
| POST | `teaching/{offering}/submit` | `teaching.marks.submit` |
| GET | `teaching/complaints` | `teaching.complaints.index` |
| GET | `teaching/complaints/{complaint}` | `teaching.complaints.show` |
| PATCH | `teaching/complaints/{complaint}` | `teaching.complaints.update` |

## Director (`role:director`)

| Method | URI | Name |
|---|---|---|
| GET | `approvals` | `approvals.index` |
| GET | `approvals/{offering}` | `approvals.show` |
| POST | `approvals/{offering}/approve` | `approvals.approve` |
| POST | `approvals/{offering}/reject` | `approvals.reject` |
| POST | `approvals/batch-approve` | `approvals.batch-approve` |
| GET | `approvals/complaints` | `approvals.complaints.index` |

## Student (`role:student`)

| Method | URI | Name |
|---|---|---|
| GET | `my/results` | `my.results.default` |
| GET | `my/results/{semester}` | `my.results.show` |
| GET | `my/results/{semester}/pdf` | `my.results.pdf` |
| GET | `my/complaints` | `my.complaints.index` |
| GET | `my/complaints/create` | `my.complaints.create` |
| POST | `my/complaints` | `my.complaints.store` |

## Reports (`role:director|admin`)

| Method | URI | Name |
|---|---|---|
| GET | `reports` | `reports.index` |
| GET | `reports/export` | `reports.export` |

---

**Total** active routes: ~80 (Fortify auth + Inertia + role-grouped CRUD/RPC). Use `php artisan route:list` for the live view.
