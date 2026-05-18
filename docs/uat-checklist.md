# UAT checklist

Manual acceptance test plan, organised by milestone (see `PLAN.md` §6). Tick the boxes as you go on demo day. Each milestone should be executable in 5-10 minutes.

**Preconditions for every milestone**
- `scripts/demo-reset.sh` has been run.
- `composer dev` is running (artisan serve + vite + queue:listen).
- Mailhog is running on `localhost:1025`.

---

## M1 — Authentication & roles

- [ ] Visit `/login`, submit empty form → see field-level "required" errors.
- [ ] Submit invalid credentials → see "These credentials do not match our records".
- [ ] Log in as `admin@scit.tukenya.ac.ke / password` → land on `/dashboard`.
- [ ] Sidebar shows the **Administration** group with 9 items including Reports + Notifications.
- [ ] Log out → land back on `/login`.
- [ ] Try `/admin/users` while logged out → redirected to `/login`.
- [ ] Log in as `dit.student1@…`, try `/admin/users` → 403 Forbidden page.
- [ ] Visit `/forgot-password`, submit your TUK email → Mailhog inbox at `:8025` shows a reset email.

## M2 — Lecturer marks entry + CSV import

- [ ] Log in as `lecturer1@scit.tukenya.ac.ke` → sidebar shows **Teaching** + **Complaints**.
- [ ] Click **My Teaching** → DataTable lists only offerings assigned to you.
- [ ] Open one `open`-status offering → marks grid is editable.
- [ ] Click a CAT 1 cell, type 8, hit Tab → draft saved.
- [ ] Click **Import CSV/XLSX** → upload a sample CSV with `reg_no, cat1, cat2, assignment, lab, exam` headers → summary shows rows imported.
- [ ] Click **Submit for approval** → offering disappears from your editable list; status now `submitted`.
- [ ] Log in as director → see the newly-submitted offering on `/approvals`.

## M3 — Director approval & publish

- [ ] Log in as `director@scit.tukenya.ac.ke` → click **Approvals**.
- [ ] Two pre-seeded `submitted` offerings are visible (one per programme).
- [ ] Click one → see the per-student marks preview with computed totals + grades (not yet persisted).
- [ ] Click **Approve & publish** → success toast, offering disappears from queue.
- [ ] Check Mailhog inbox `:8025` → one email per enrolled student arrives within seconds.
- [ ] Check `storage/logs/laravel.log` → one `[sms:log] outbound` line per enrolled student.
- [ ] Log in as `admin@…` → `/admin/notifications` → see the new rows.
- [ ] Repeat for the second offering and pick **Reject** instead → enter a reason → confirm offering returns to `open` with the reason visible.

## M4 — Student results + PDF

- [ ] Log in as `dit.student1@scit.tukenya.ac.ke` → sidebar shows **My Results** + **My Complaints**.
- [ ] Click **My Results** → see current-semester row(s).
- [ ] Switch the Semester dropdown if multiple terms have data.
- [ ] Click **Download PDF** → browser saves a branded transcript with TUK + SCIT logos, student bio, marks table, totals + classification.
- [ ] Confirm Cumulative GPA card is populated.

## M5 — Notifications

- [ ] After M3 publish, the same student you log in as next should have **3 channels** all firing:
  - [ ] Mailhog email visible.
  - [ ] `[sms:log] outbound` line in `laravel.log`.
  - [ ] `/admin/notifications` row with this student as recipient.
- [ ] Verify the SMS payload is ≤ 160 chars and contains the unit code + semester.

## M6 — Complaints

- [ ] Log in as `dit.student2@…` → click **My Complaints** → see seeded entries.
- [ ] Click **Raise complaint** → form lists only published-and-not-already-complained units.
- [ ] Submit a complaint with subject + 50-char description → success toast.
- [ ] Log out → log in as the lecturer for that unit (check the seeder for the mapping) → `/teaching/complaints` shows the open complaint.
- [ ] Click the row → status auto-transitions to `in_review` (visible in the badge).
- [ ] Pick **Resolved**, write a 100-char response, submit → toast confirms notification sent.
- [ ] Check Mailhog + log + notifications viewer → all three channels recorded.
- [ ] Log in as director → `/approvals/complaints` → resolved complaint visible in audit table.

## M7 — Reports

- [ ] Log in as director (or admin) → `/reports`.
- [ ] Pass rate chart shows bars for each published unit.
- [ ] Grade distribution shows all five letters (some may be 0).
- [ ] GPA trend chart shows one or two lines per programme.
- [ ] KPI tiles populated (students, pass %, top, bottom).
- [ ] Switch Semester dropdown → charts update.
- [ ] Switch Programme dropdown → charts narrow to that programme.
- [ ] Click **Download Excel** → workbook saves with three sheets: Pass Rate, Grade Distribution, GPA Trend.
- [ ] Log in as student / lecturer → `/reports` returns 403.

---

## Sign-off

- [ ] All boxes above ticked.
- [ ] No console errors during the demo flow.
- [ ] No queued jobs left over after the last action (`SELECT count(*) FROM jobs` returns 0 once the worker drains).
- [ ] `composer ci:check` green in CI.
- [ ] `npm run test:e2e` green.

| Tester | Date | Signature |
|---|---|---|
| | | |
