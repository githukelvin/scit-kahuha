#!/usr/bin/env bash
# Dump the configured database to storage/backups/ with a timestamped filename.
# Supports MySQL (mysqldump) and SQLite (file copy). Reads credentials from .env.

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

if [[ ! -f .env ]]; then
    echo "ERROR: .env not found at $ROOT_DIR — copy .env.example first." >&2
    exit 1
fi

# shellcheck disable=SC1091
set -a; source <(grep -E '^(DB_|APP_)' .env | sed 's/[[:space:]]*#.*$//'); set +a

TS="$(date +%Y%m%d-%H%M%S)"
OUT_DIR="storage/backups"
mkdir -p "$OUT_DIR"

case "${DB_CONNECTION:-mysql}" in
    mysql)
        OUT="$OUT_DIR/${DB_DATABASE:-scit_rms}-${TS}.sql"
        echo "→ mysqldump ${DB_DATABASE} → $OUT"
        mysqldump \
            --host="${DB_HOST:-127.0.0.1}" \
            --port="${DB_PORT:-3306}" \
            --user="${DB_USERNAME:-root}" \
            --password="${DB_PASSWORD:-}" \
            --single-transaction \
            --routines \
            --triggers \
            "${DB_DATABASE:-scit_rms}" > "$OUT"
        echo "✓ wrote $(wc -c < "$OUT") bytes"
        ;;
    sqlite)
        SRC="${DB_DATABASE:-database/database.sqlite}"
        OUT="$OUT_DIR/sqlite-${TS}.sqlite"
        echo "→ copy $SRC → $OUT"
        cp "$SRC" "$OUT"
        echo "✓ wrote $(wc -c < "$OUT") bytes"
        ;;
    *)
        echo "ERROR: unsupported DB_CONNECTION '${DB_CONNECTION}'." >&2
        exit 1
        ;;
esac
