#!/usr/bin/env bash
# ───────────────────────────────────────────────────────────────────────────
# Runs ON the Hostinger server, called by .github/workflows/deploy.yml after
# the release archive has been copied to $ARCHIVE.
#
# Layout:
#
#   ~/apps/hotels/
#     releases/<time>-<sha>/  one directory per deploy, never reused
#     shared/.env             written once on the server; never in Git
#     shared/storage/         logs, sessions, cache — survives every deploy
#     shared/uploads/         hotel photos uploaded from the back office
#     backups/                mysqldump taken before any migration
#     current -> releases/<time>-<sha>
#
#   ~/domains/mohamedabdoo.com/public_html/hotels -> ~/apps/hotels/current
#     (the subdomain's document root; bin/cron.sh re-creates the link every
#      minute in case another site's deploy replaced public_html)
#
# Migrations on an installed database never run by themselves: a release
# with pending migrations stops before the switch and the live site stays
# as it is. Re-run the workflow by hand with run_migrations=true to back up
# the database and apply them. A fresh database is set up by /install.
# ───────────────────────────────────────────────────────────────────────────
set -euo pipefail

: "${RELEASE:?}" "${ARCHIVE:?}"
RUN_MIGRATIONS="${RUN_MIGRATIONS:-false}"
# true: the site runs as a public live demo (see DEMO_MODE in .env.example).
DEMO="${DEMO:-false}"
PHP="${PHP_BIN:-/usr/bin/php}"
APP_DIR="${APP_DIR:-$HOME/apps/hotels}"
SITE_URL="${SITE_URL:-https://hotels.mohamedabdoo.com}"
SITE_LINK="${SITE_LINK:-$HOME/domains/mohamedabdoo.com/public_html/hotels}"
KEEP_RELEASES=5

release_dir="$APP_DIR/releases/$(date +%Y%m%d%H%M%S)-${RELEASE:0:12}"
shared="$APP_DIR/shared"

log() { printf '\n▶ %s\n' "$*"; }

mkdir -p "$APP_DIR/releases" "$APP_DIR/backups" \
         "$shared/storage/cache" "$shared/storage/logs" "$shared/storage/sessions" "$shared/uploads"

# First deploy: the site was uploaded by hand into $SITE_LINK as a real
# folder. Keep its .env and uploads; the folder itself is moved aside later,
# never deleted.
if [ ! -f "$shared/.env" ] && [ -d "$SITE_LINK" ] && [ ! -L "$SITE_LINK" ] && [ -f "$SITE_LINK/.env" ]; then
    log "Adopting .env and uploads from the hand-uploaded copy"
    install -m 600 "$SITE_LINK/.env" "$shared/.env"
    if [ -d "$SITE_LINK/public/uploads" ]; then
        cp -an "$SITE_LINK/public/uploads/." "$shared/uploads/"
    fi
fi
[ -f "$shared/.env" ] || { echo "::error::Missing $shared/.env — create it on the server first." >&2; exit 1; }

if [ "$DEMO" = "true" ] && ! grep -q '^DEMO_MODE=' "$shared/.env"; then
    log "Turning on demo mode"
    printf '\nDEMO_MODE=true\n' >> "$shared/.env"
fi

log "Unpacking release $RELEASE"
mkdir -p "$release_dir"
# Until the switch, any failure removes the half-prepared release.
switched=""
trap '[ -n "$switched" ] || rm -rf "$release_dir"' EXIT
tar -xzf "$ARCHIVE" -C "$release_dir"
rm -f "$ARCHIVE"

# The guard that stops PHP running in uploads ships with the code; refresh it.
install -m 644 "$release_dir/public/uploads/.htaccess" "$shared/uploads/.htaccess"
rm -rf "$release_dir/storage" "$release_dir/public/uploads"
ln -s "$shared/storage" "$release_dir/storage"
ln -s "$shared/uploads" "$release_dir/public/uploads"
ln -s "$shared/.env" "$release_dir/.env"
chmod 755 "$release_dir/bin/cron.sh"

cd "$release_dir"

log "Checking migrations"
if ! status_out="$("$PHP" bin/console migrate:status 2>&1)"; then
    echo "$status_out" >&2
    echo "::error::Could not read migration status (database unreachable?). The live site was NOT changed." >&2
    rm -rf "$release_dir"
    exit 1
fi
printf '%s\n' "$status_out"
pending="$(printf '%s\n' "$status_out" | grep -c '^Pending:' || true)"

if [ "$pending" -gt 0 ] && printf '%s' "$status_out" | grep -q '^Installed: yes'; then
    if [ "$RUN_MIGRATIONS" != "true" ]; then
        echo "::error::$pending pending migration(s). The live site was NOT changed. Re-run the workflow manually with run_migrations=true." >&2
        rm -rf "$release_dir"
        exit 1
    fi

    log "Backing up the database before migrating"
    db_conf="$(mktemp)"
    chmod 600 "$db_conf"
    "$PHP" -r '
        $env = [];
        foreach (file($argv[1], FILE_IGNORE_NEW_LINES) as $line) {
            $line = trim($line);
            if ($line === "" || $line[0] === "#" || !str_contains($line, "=")) { continue; }
            [$key, $value] = explode("=", $line, 2);
            $env[trim($key)] = trim(trim($value), "\"'\''");
        }
        $v = fn ($k) => $env[$k] ?? "";
        printf("[client]\nhost=%s\nport=%s\nuser=%s\npassword=\"%s\"\n",
            $v("DB_HOST") ?: "127.0.0.1", $v("DB_PORT") ?: "3306", $v("DB_USERNAME"), $v("DB_PASSWORD"));
        echo $v("DB_DATABASE"), PHP_EOL;
    ' "$shared/.env" > "$db_conf.raw"
    head -n -1 "$db_conf.raw" > "$db_conf"
    db_name="$(tail -n 1 "$db_conf.raw")"
    rm -f "$db_conf.raw"
    backup="$APP_DIR/backups/$(date +%Y%m%d-%H%M%S)-${RELEASE:0:12}.sql.gz"
    mysqldump --defaults-extra-file="$db_conf" --single-transaction --no-tablespaces "$db_name" | gzip > "$backup"
    rm -f "$db_conf"
    chmod 600 "$backup"
    echo "Backup: $backup"

    log "Migrating"
    "$PHP" bin/console migrate
fi

if printf '%s' "$status_out" | grep -q '^Installed: no' && grep -q '^DEMO_MODE=true' "$shared/.env"; then
    log "Empty database in demo mode: loading the demo"
    "$PHP" bin/console demo:reset
fi

previous="$(readlink "$APP_DIR/current" 2>/dev/null || true)"

log "Switching current -> $(basename "$release_dir")"
ln -sfn "$release_dir" "$APP_DIR/current.tmp"
mv -Tf "$APP_DIR/current.tmp" "$APP_DIR/current"
switched=1

log "Linking the subdomain"
if [ -d "$SITE_LINK" ] && [ ! -L "$SITE_LINK" ]; then
    aside="$APP_DIR/manual-upload-$(date +%Y%m%d%H%M%S)"
    mv "$SITE_LINK" "$aside"
    echo "Moved the hand-uploaded copy to $aside (kept, not deleted)."
fi
ln -sfn "$APP_DIR/current" "$SITE_LINK"

log "Health check"
ok=""
for _ in 1 2 3 4 5 6; do
    if curl -fsS -o /dev/null --max-time 10 "$SITE_URL/health"; then ok=1; break; fi
    sleep 5
done
if [ -z "$ok" ]; then
    echo "::error::$SITE_URL/health did not answer after the switch." >&2
    if [ -n "$previous" ] && [ -d "$previous" ]; then
        ln -sfn "$previous" "$APP_DIR/current.tmp"
        mv -Tf "$APP_DIR/current.tmp" "$APP_DIR/current"
        echo "Rolled back to $previous" >&2
    fi
    exit 1
fi

log "Pruning old releases (keeping $KEEP_RELEASES)"
cd "$APP_DIR/releases"
ls -1 | sort -r | tail -n +$((KEEP_RELEASES + 1)) | while read -r old; do
    [ "$APP_DIR/releases/$old" = "$(readlink "$APP_DIR/current")" ] || rm -rf "${APP_DIR:?}/releases/$old"
done

log "Deployed $RELEASE"
