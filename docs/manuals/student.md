# Student user manual

Welcome to SCIT RMS. As a student, you can view your published results per semester, download a branded PDF transcript and raise complaints if anything looks off.

## 1. Log in

1. Visit `http://localhost:8000` (or the URL your administrator provides).
2. Enter your TUK email (e.g. `dit.student1@scit.tukenya.ac.ke`) and the password set for you.
3. You land on the **Dashboard** with quick links to your studies.

> Screenshot placeholder: dashboard-student.png

## 2. View your results

1. Click **My Results** in the left sidebar (or the dashboard tile).
2. The default view shows the **active semester** with all your enrolled units.
3. For each unit you see: unit code, unit name, credit hours, total score, grade and credit points.
4. Below the table: per-semester totals (credit hours attempted, credit points earned, semester GPA, classification) plus a **Cumulative GPA** card.
5. Use the **Semester** dropdown at the top to switch between any term where you have results.

> Screenshot placeholder: my-results.png

## 3. Download the PDF transcript

1. From `/my/results`, click **Download PDF**.
2. The browser saves an A4 PDF with the TUK + SCIT logos, your bio, the mark table, totals and classification.
3. Filename format: `transcript-{regno}-{semester}.pdf`.

## 4. Raise a complaint

1. Click **My Complaints** in the sidebar.
2. Click **Raise complaint**.
3. The form lists only units that:
   - Have published results.
   - Don't already have an active complaint from you.
4. Pick the unit, enter a subject (5–150 chars) and description (20–2000 chars), then submit.
5. You're returned to `/my/complaints` with a success toast.
6. When your lecturer responds you'll receive:
   - An email at your TUK address (visible in Mailhog at <http://localhost:8025> during the demo).
   - An SMS (in dev: logged to `storage/logs/laravel.log`).
   - A row in your notifications.

> Screenshot placeholder: raise-complaint.png

## FAQ

**My result for a unit isn't showing up.**
Results only appear after the director publishes them. Until then, your lecturer is still finalising marks.

**I can't raise a second complaint on the same unit.**
That's by design — only one active complaint per unit at a time. Once it's resolved or rejected you can file again if needed.

**I lost my password.**
Use **Forgot password** on the login page; a reset link is emailed to your TUK address.
