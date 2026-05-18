# Database reference

MySQL 8 schema (also runs on SQLite for the test environment). All FKs use `cascade on delete` unless noted otherwise. Run `php artisan db:show --counts` for the live snapshot.

## Entity-relationship diagram

```mermaid
erDiagram
    users ||--o| students : "has profile"
    users ||--o{ unit_offerings : "teaches as lecturer"
    users ||--o{ complaints : "assigned lecturer"
    users ||--o{ results : "approved_by"
    programmes ||--o{ students : "enrolls"
    programmes ||--o{ units : "owns"
    semesters ||--o{ unit_offerings : "scheduled in"
    units ||--o{ unit_offerings : "instantiated as"
    unit_offerings ||--o{ enrollments : "has"
    students ||--o{ enrollments : "registers"
    enrollments ||--o{ marks : "scored on"
    enrollments ||--o| results : "produces"
    enrollments ||--o{ complaints : "subject of"
    students ||--o{ complaints : "raised by"
    users ||--o{ notifications : "notifiable"

    users {
        id PK
        name
        email UNIQUE
        phone
        password
        email_verified_at
    }
    students {
        id PK
        user_id FK
        programme_id FK
        reg_no UNIQUE
        current_semester
        year_admitted
    }
    programmes {
        id PK
        code UNIQUE
        name
        type
        duration_semesters
    }
    semesters {
        id PK
        name
        academic_year
        start_date
        end_date
        is_active
    }
    units {
        id PK
        programme_id FK
        code UNIQUE
        name
        credit_hours
    }
    unit_offerings {
        id PK
        unit_id FK
        semester_id FK
        lecturer_id FK
        status "open|submitted|approved|published"
        rejection_reason
    }
    enrollments {
        id PK
        student_id FK
        unit_offering_id FK
        status "active|dropped|completed"
    }
    marks {
        id PK
        enrollment_id FK
        assessment_type "cat1|cat2|assignment|lab|exam"
        score
        max_score
        entered_by FK
    }
    results {
        id PK
        enrollment_id FK
        total_score
        grade "A..F"
        credit_points
        status "draft|published"
        approved_by FK
        published_at
    }
    complaints {
        id PK
        student_id FK
        enrollment_id FK
        lecturer_id FK
        subject
        description
        status "open|in_review|resolved|rejected"
        resolution
        resolved_at
    }
    notifications {
        id UUID PK
        type
        notifiable_type
        notifiable_id
        data JSON
        read_at
    }
```

## Table dictionary

### `users`
Fortify-managed auth user. Spatie roles attach via `model_has_roles`. Sprint 5 added `phone` (nullable string-20).

### `students`
1:1 profile table for users with the `student` role. `reg_no` is the SCIE-formatted registration number (e.g. `SCIE/00001P/2024`).

### `programmes`
Top-level academic programme (DIT, BSCC, …). `type` is `diploma|btech`. `duration_semesters` drives student progression UI.

### `semesters`
Active and prior academic terms. `is_active` defines the current term for the lecturer / student dashboards.

### `units`
Programme-specific unit (e.g. SCIT1101 — Introduction to Computer Studies). `credit_hours` drives GPA + report calculations.

### `unit_offerings`
A unit instantiated for a specific semester and a specific lecturer. `status` is the workflow:
- `open` → lecturer is entering marks
- `submitted` → lecturer has finalised; awaiting director
- `approved` → transient state (rarely seen; `publish` flips straight to `published`)
- `published` → results live to students; notifications dispatched

### `enrollments`
A student registered for a specific `unit_offering`. `status` reflects whether the student is `active`, has `dropped`, or `completed`. Each enrollment yields up to 5 `marks` and exactly 0 or 1 `result`.

### `marks`
Per-assessment-component score. `Mark::ASSESSMENTS` enumerates `cat1` (10), `cat2` (10), `assignment` (5), `lab` (5), `exam` (70). `Mark::gradeFor(float $total)` returns the grade letter from the sum.

### `results`
Persisted output of `ResultComputer::publish()` — frozen total + grade + credit-points at publish time. `Result::isPass()` returns `grade !== 'F'`. `published_at` is set by `publish()`, never edited later.

### `complaints`
Sprint 6. Status state machine: `open → in_review → resolved | rejected`. `lecturer_id` is denormalised at creation from the enrollment's offering for queue stability. `resolution` is set when the lecturer responds; `resolved_at` is set at the same time.

### `notifications`
Standard Laravel notifications table (UUID PK). `data->sms_payload` lets the admin notifications viewer surface the SMS text alongside the email subject without re-rendering the channel.

## Migrations (12 total, in order)

1. `0001_01_01_000000_create_users_table`
2. `0001_01_01_000001_create_cache_table`
3. `0001_01_01_000002_create_jobs_table`
4. `2025_*_create_permission_tables` (spatie)
5. `2026_*_create_programmes_table`
6. `2026_*_create_semesters_table`
7. `2026_*_create_units_table`
8. `2026_*_create_students_table`
9. `2026_*_create_unit_offerings_table`
10. `2026_*_create_enrollments_table`
11. `2026_05_17_*_create_results_table` (with `rejection_reason` column added)
12. `2026_05_17_*_create_marks_table`
13. `2026_05_17_120010_add_phone_to_users_table` (Sprint 5)
14. `2026_05_18_123158_create_notifications_table` (Sprint 5)
15. `2026_05_18_154835_create_complaints_table` (Sprint 6)

(`MigrationRollbackTest` rolls back 12 most-recent migrations and re-applies them, asserting all domain tables disappear and reappear.)
