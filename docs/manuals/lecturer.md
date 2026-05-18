# Lecturer user manual

As a lecturer you enter marks for your assigned unit offerings, optionally upload them in bulk via CSV/XLSX, submit them for director approval, and respond to any student complaints on your units.

## 1. Log in

1. Go to `http://localhost:8000` and sign in with your TUK email.
2. The dashboard shows your **Teaching** quick-links.

> Screenshot placeholder: dashboard-lecturer.png

## 2. View your offerings

1. Click **My Teaching** in the sidebar.
2. You see only offerings assigned to you — DataTable with unit, semester, status, enrolled count.
3. Click any row to open the marks editor.

## 3. Enter marks

1. The marks grid lists every enrolled student.
2. Columns: CAT 1 (max 10), CAT 2 (max 10), Assignment (max 5), Lab (max 5), Exam (max 70).
3. Click a cell to edit. Values are validated client-side (out-of-range numbers are rejected).
4. The grid auto-saves draft marks per row.

> Screenshot placeholder: marks-grid.png

## 4. Import marks from CSV / XLSX

1. Click **Import CSV/XLSX** above the grid.
2. Drop a `.csv` or `.xlsx` file. The first column must be the student's `reg_no`; the remaining columns must be one of `cat1, cat2, assignment, lab, exam` (case-insensitive).
3. Header row is required. Extra columns are ignored.
4. After upload you get an inline summary: rows imported, rows skipped (with reason).
5. Save to persist into the live grid.

## 5. Submit for approval

1. Once all marks are entered, click **Submit for approval**.
2. The system flips the offering from `open` to `submitted` and notifies the director.
3. You can no longer edit marks until the director either approves (publishes) or rejects (sends back with a reason).

## 6. Respond to complaints

1. Click **Complaints** in the sidebar (under Teaching).
2. The queue lists every complaint on your published offerings.
3. Click a row to open the detail page. The system automatically transitions the complaint from `open` to `in_review`.
4. Review:
   - The student's name, registration number, programme.
   - The unit + semester being complained about.
   - The student's filed text.
   - A **read-only** breakdown of the marks + computed total/grade.
5. Pick a decision (Resolved or Rejected) and write a response (10–1000 characters).
6. Click **Send response & close**. The student is notified immediately.

> Screenshot placeholder: complaint-resolve.png

## CSV format example

```csv
reg_no,cat1,cat2,assignment,lab,exam
SCIE/00001P/2024,9,8,4,5,55
SCIE/00002P/2024,7,9,5,4,60
```

## FAQ

**Director rejected my submission — what now?**
The offering returns to `open` with the rejection reason visible on the marks page. Fix the marks and resubmit.

**Can I edit marks after publish?**
No. Once results are published they're locked. Use the complaints flow to surface issues; for genuine corrections, the director can re-open the offering manually.
