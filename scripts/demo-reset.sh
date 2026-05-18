#!/usr/bin/env bash
# Reset the demo: fresh migrations, seed, cache + queue clears.
# Prints the seeded demo credentials at the end.

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

echo "→ migrate:fresh --seed"
php artisan migrate:fresh --seed --no-interaction

echo "→ clearing caches"
php artisan optimize:clear

echo "→ truncating queue + notifications tables (keep schema)"
php artisan tinker --execute="
    \Illuminate\Support\Facades\DB::table('jobs')->truncate();
    \Illuminate\Support\Facades\DB::table('failed_jobs')->truncate();
"

cat <<'CREDS'

╭──────────────────────────────────────────────────────────────╮
│                  SCIT RMS — demo credentials                 │
├──────────────────────────────────────────────────────────────┤
│ Admin     admin@scit.tukenya.ac.ke          password         │
│ Director  director@scit.tukenya.ac.ke       password         │
│ Lecturer  lecturer1@scit.tukenya.ac.ke      password         │
│           lecturer2@…  lecturer3@…                           │
│ Student   dit.student1@scit.tukenya.ac.ke   password         │
│           dit.student2@…  …dit.student15@…                   │
│           bscc.student1@…  …bscc.student15@…                 │
╰──────────────────────────────────────────────────────────────╯

Demo state:
  • 30 students (15 DIT + 15 BSCC)
  • 2 published offerings (one per programme) with full marks + results
  • 2 submitted offerings (one per programme) ready for the director to approve
  • 5 complaints across mixed statuses (open / in_review / resolved / rejected)

Demo flow:
  1. Mailhog must be running (port 1025 / UI 8025) for the email side of notifications.
  2. composer dev   (starts artisan serve, vite, queue:listen, log tail)
  3. Visit http://127.0.0.1:8000 and log in with any of the credentials above.

CREDS
