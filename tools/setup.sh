#!/bin/sh
# Installs WordPress, activates the Sably theme (pages, tables and roles are created
# on activation) and loads the demo data. Safe to run again: it resets the demo data.
# Usage: docker compose run --rm cli /tools/setup.sh
set -e

URL="${SABLY_URL:-http://localhost:4290}"

until wp db check --quiet >/dev/null 2>&1; do echo "Waiting for the database..."; sleep 2; done

if ! wp core is-installed 2>/dev/null; then
  wp core install --url="$URL" --title="Sably" \
    --admin_user=admin --admin_password=admin-password --admin_email=admin@example.com --skip-email
  wp post delete 1 2 3 --force >/dev/null 2>&1 || true
fi

wp option update blogdescription "La CV-thèque en ligne" >/dev/null
wp option update timezone_string "Europe/Paris" >/dev/null
wp option update date_format "d/m/Y" >/dev/null
wp theme activate sably
wp eval 'sably_install(); echo "Sably pages, roles and tables ready.\n";'
wp rewrite flush --hard >/dev/null 2>&1 || wp rewrite flush
wp eval-file /tools/seed.php
