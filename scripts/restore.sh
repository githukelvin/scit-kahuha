#!/usr/bin/env bash
# Restore a database backup created by scripts/backup.sh.
# Usage: scripts/restore.sh <backup-file>

set -euo pipefail

if [[ $# -ne 1 ]]; then
    echo "Usage: scripts/restore.sh <backup-file>" >&2
    exit 1
fi

BACKUP="$1"
if [[ ! -f "$BACKUP" ]]; then
    echo "ERROR: backup file not found: $BACKUP" >&2
    exit 1
fi

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

if [[ ! -f .env ]]; then
    echo "ERROR: .env not found at $ROOT_DIR" >&2
    exit 1
fi

# shellcheck disable=SC1091
set -a; source <(grep -E '^(DB_|APP_)' .env | sed 's/[[:space:]]*#.*$//'); set +a

echo "WARNING: this will overwrite the current ${DB_CONNECTION:-mysql} database."
read -r -p "Continue? (yes/N) " ans
[[ "$ans" == "yes" ]] || { echo "aborted"; exit 1; }

case "${DB_CONNECTION:-mysql}" in
    mysql)
        echo "→ restoring $BACKUP into ${DB_DATABASE}"
        mysql \
            --host="${DB_HOST:-127.0.0.1}" \
            --port="${DB_PORT:-3306}" \
            --user="${DB_USERNAME:-root}" \
            --password="${DB_PASSWORD:-}" \
            "${DB_DATABASE:-scit_rms}" < "$BACKUP"
        echo "✓ restore complete"
        ;;
    sqlite)
        DEST="${DB_DATABASE:-database/database.sqlite}"
        echo "→ copying $BACKUP → $DEST"
        cp "$BACKUP" "$DEST"
        echo "✓ restore complete"
        ;;
    *)
        echo "ERROR: unsupported DB_CONNECTION '${DB_CONNECTION}'." >&2
        exit 1
        ;;
esac
