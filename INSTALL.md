# INSTALL — SCIT RMS local setup

Local-only setup for Ubuntu / Debian / macOS. The project is designed to run on a single development machine; production deployment is out of scope per `PLAN.md` §9.

## Prerequisites

| Tool | Version | How to install (Ubuntu) |
|---|---|---|
| PHP | **8.4** with `mbstring`, `xml`, `bcmath`, `mysql`, `gd`, `zip`, `intl`, `curl`, `sqlite3` | `sudo apt install php8.4 php8.4-{mbstring,xml,bcmath,mysql,gd,zip,intl,curl,sqlite3}` |
| Composer | 2.x | `curl -sS https://getcomposer.org/installer | php; sudo mv composer.phar /usr/local/bin/composer` |
| Node.js | **22 LTS** | `nvm install 22 && nvm use 22` |
| MySQL | 8.x **or** SQLite | `sudo apt install mysql-server` (or rely on SQLite — see `.env`) |
| Mailhog | latest | `sudo apt install mailhog` or [github.com/mailhog/MailHog](https://github.com/mailhog/MailHog) |
| Xdebug or PCOV | optional, for coverage | `sudo apt install php8.4-xdebug` |

## Setup steps

```bash
git clone https://github.com/githukelvin/scit-kahuha.git
cd scit-kahuha

cp .env.example .env
php artisan key:generate

composer install
npm ci

# Edit .env: set DB_CONNECTION (mysql|sqlite) and DB_* credentials.
# Mail defaults are already wired to Mailhog (localhost:1025).
# SMS_DRIVER=log is the dev default — no AT account needed.

scripts/demo-reset.sh
```

The reset script runs `migrate:fresh --seed`, clears caches and prints the demo credentials.

## Running the app

```bash
# Option 1: composer dev runs everything (artisan serve + vite + queue:listen + log tail)
composer dev

# Option 2: each process in its own terminal
php artisan serve         # http://127.0.0.1:8000
npm run dev               # vite dev server
php artisan queue:listen  # processes ShouldQueue notifications
mailhog                   # SMTP catcher (port 1025, UI 8025)
```

## Notification stack

- **Email** — outbound mail is sent via SMTP to Mailhog by default. View the inbox at <http://localhost:8025>.
- **SMS** — `SMS_DRIVER=log` writes outbound payloads to `storage/logs/laravel.log`. Flip to `SMS_DRIVER=africastalking` and fill `SMS_AT_USERNAME` / `SMS_AT_API_KEY` in `.env` to send real SMS via Africa's Talking sandbox.
- **Database** — every dispatch also writes a row to the `notifications` table, surfaced by the admin notifications viewer (`/admin/notifications`).

## Tests

```bash
composer ci:check                  # ESLint + Prettier + tsc + Pint + 175 Pest tests
php artisan test --coverage        # requires Xdebug or PCOV
npm run test:e2e                   # Playwright golden-path (needs the dev server running)
```

`composer dev` keeps the dev server alive while you run E2E. Without it, Playwright's `webServer` config will start `php artisan serve` and `npm run dev` for you.

## Ops scripts

```bash
scripts/backup.sh        # dumps configured DB to storage/backups/{db}-YYYYMMDD-HHMMSS.sql
scripts/restore.sh <file># interactive restore (asks "yes" to confirm)
scripts/demo-reset.sh    # migrate:fresh --seed + cache clear + credentials banner
```

## Queue worker for production-like operation

The application uses Laravel's `database` queue driver. For demo / development, `composer dev` runs `php artisan queue:listen` for you. For a longer-running setup, you can either:

- run `php artisan queue:work --tries=3 --max-time=3600` in a `tmux` / `screen` session, or
- install a Supervisor unit (sample template):

```ini
; /etc/supervisor/conf.d/scit-queue.conf
[program:scit-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/scit-kahuha/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/scit-kahuha/storage/logs/queue.log
```

## Troubleshooting

- **`mysqldump: command not found`** — install `mysql-client` (`sudo apt install mysql-client`) or use the SQLite-mode of `scripts/backup.sh`.
- **Mailhog connection refused** — confirm Mailhog is bound to `localhost:1025` (`ss -tlnp | grep 1025`).
- **Tests fail with `BadMethodCallException: getData`** — that's a known pattern for Inertia test responses; use `getOriginalContent()` instead of `getData()`.
- **`Notifications fired twice`** — never add explicit `Event::listen` in `AppServiceProvider::boot()` for an event whose listener is auto-discovered from its typehinted `handle()` method (see `docs/conventions.md`).
- **Playwright says "browser not installed"** — run `npx playwright install chromium`.
