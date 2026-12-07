#!/usr/bin/env bash
# Start WordPress, install it, install XParser + sample theme from dist/*.zip, seed test data.
set -euo pipefail
source "$(dirname "$0")/env.sh" "${1:-latest}"
docker compose -f "$XP_DIR/compose.yml" -p "$XP_PROJECT" up -d wp
for i in $(seq 1 60); do
  wpcli db query 'SELECT 1' 2>/dev/null | grep -q 1 && break
  sleep 2
done
wpcli core install --url="http://localhost:$WP_PORT" --title='テスト & サイト' --admin_user=admin --admin_password=admin --admin_email=admin@example.com --skip-email
wpcli plugin install /dist/xparser.zip --force --activate
wpcli theme install /dist/xparser-sample.zip --force --activate
docker compose -f "$XP_DIR/compose.yml" -p "$XP_PROJECT" run --rm -T --entrypoint sh cli -c 'cp -r /xp-themes/. /var/www/html/wp-content/themes/ && mkdir -p /var/www/html/wp-content/mu-plugins' 2>/dev/null
wpcli option update blogdescription '日本語の説明 <b>&</b>' >/dev/null
wpcli rewrite structure '/%postname%/' >/dev/null
wpcli eval-file - < "$XP_DIR/seed.php"
echo
wpcli core is-installed && echo "Ready: http://localhost:$WP_PORT (WordPress $(wpcli core version))"
