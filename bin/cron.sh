#!/usr/bin/env bash
# Hostinger cron entry, every minute:
#   /bin/bash /home/<user>/apps/hotels/current/bin/cron.sh
#
# The subdomain's document root sits inside public_html, which another site's
# deploy can replace. Put the link back if it went missing, then run the
# scheduler.
set -euo pipefail

APP_DIR="${APP_DIR:-$HOME/apps/hotels}"
SITE_LINK="${SITE_LINK:-$HOME/domains/mohamedabdoo.com/public_html/hotels}"
PHP="${PHP_BIN:-/usr/bin/php}"

if [ ! -e "$SITE_LINK" ] && [ -d "$(dirname "$SITE_LINK")" ]; then
    ln -s "$APP_DIR/current" "$SITE_LINK"
fi

exec "$PHP" "$APP_DIR/current/bin/console" schedule:run
