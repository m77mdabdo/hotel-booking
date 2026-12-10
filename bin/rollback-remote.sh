#!/usr/bin/env bash
# Points ~/apps/hotels/current back at the release before it.
# Called by .github/workflows/deploy.yml with rollback=true. The database is
# not touched: restore a file from ~/apps/hotels/backups by hand if needed.
set -euo pipefail

APP_DIR="${APP_DIR:-$HOME/apps/hotels}"
current="$(readlink "$APP_DIR/current")"
previous=""
for dir in $(ls -1d "$APP_DIR"/releases/* | sort -r); do
    if [[ "$(basename "$dir")" < "$(basename "$current")" ]]; then previous="$dir"; break; fi
done

[ -n "$previous" ] || { echo "::error::No earlier release to roll back to." >&2; exit 1; }

ln -sfn "$previous" "$APP_DIR/current.tmp"
mv -Tf "$APP_DIR/current.tmp" "$APP_DIR/current"
echo "current -> $previous (was $current)"
