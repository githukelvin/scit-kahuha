# Director user manual

As the school director you review submitted offerings, approve or reject them, audit complaints, and read the school-wide analytics dashboard.

## 1. Log in & approvals queue

1. Sign in with your TUK email.
2. Click **Approvals** in the sidebar.
3. You see every offering currently in `submitted` status — unit, lecturer, semester, enrolled count, submission timestamp.

> Screenshot placeholder: approvals-queue.png

## 2. Review a submitted offering

1. Click a row to open the detail view.
2. You see:
   - The unit, semester and assigned lecturer.
   - Per-student rows with all five mark components, the computed total and the predicted grade (computed live but not yet persisted).
   - Summary stats: average score, pass rate preview, classification distribution.
3. Verify the marks look reasonable.

## 3. Approve & publish

1. Click **Approve & publish**.
2. The system:
   - Persists all Result rows (total + grade + credit points) into the database.
   - Flips the offering to `published`.
   - Dispatches `ResultsPublished`, which fans out **one notification per enrolled student** across email + SMS + database.
3. You're returned to `/approvals` with a success toast.
4. Students see the new results on their `/my/results` page immediately. Email + SMS arrive within seconds (assuming the queue worker is running).

## 4. Reject

1. If something is wrong (e.g. missing marks for several students), click **Reject**.
2. Enter a rejection reason (required, 5–500 chars) so the lecturer knows what to fix.
3. The offering returns to `open` status with the rejection reason visible on the lecturer's marks page.

## 5. Audit complaints

1. Click **Complaints Audit** (under Approvals).
2. Read-only DataTable across **every** complaint in the system — student, unit, lecturer, status, resolution preview.
3. Searchable by student name. Use this to spot patterns (one lecturer with many open complaints, for example).

> Screenshot placeholder: complaints-audit.png

## 6. Reports & analytics

1. Click **Reports** in the sidebar.
2. The dashboard shows:
   - **KPI tiles**: total students with published results, overall pass-rate, top + bottom unit.
   - **Pass rate per unit** bar chart.
   - **Grade distribution** bar chart (A–F).
   - **Programme GPA trend** line chart (one line per programme across semesters).
3. Filter by **Semester** and / or **Programme** using the dropdowns.
4. Click **Download Excel** for a three-sheet workbook: Pass Rate, Grade Distribution, GPA Trend.

> Screenshot placeholder: reports.png

## FAQ

**Approval is irreversible — what if I publish by mistake?**
Stop the queue worker (`Ctrl-C` the `queue:listen` process), restore the latest DB backup (`scripts/restore.sh`), and re-run.

**Can I edit a result after publishing?**
Not from this UI. The supported correction path is: lecturer resolves the complaint with the corrected number written into the resolution text, OR the admin re-opens the offering through Tinker / SQL.

**Reports look sparse on a fresh semester.**
The dashboard only counts **published** results. Once the first lecturer of the term submits and you approve, the charts populate.
