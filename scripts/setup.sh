#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
export MSYS_NO_PATHCONV=1
ENV_FILE="${ENV_FILE:-.env}"
case "$ENV_FILE" in
    /*|./*|[A-Za-z]:*) ;;
    *) ENV_FILE="./$ENV_FILE" ;;
esac
[ -f "$ENV_FILE" ] || cp .env.example "$ENV_FILE"
set -a
. "$ENV_FILE"
set +a

dc() { docker compose --env-file "$ENV_FILE" "$@"; }
wp() { dc --profile cli run --rm -T wpcli wp "$@"; }

dc up -d --wait db wordpress mailpit

until wp core version >/dev/null 2>&1; do sleep 3; done

if ! wp core is-installed >/dev/null 2>&1; then
    wp core install --url="$WP_URL" --title="Saggar" --admin_user="$WP_ADMIN_USER" --admin_password="$WP_ADMIN_PASSWORD" --admin_email="$WP_ADMIN_EMAIL" --skip-email
fi

wp plugin is-installed woocommerce || wp plugin install woocommerce
wp plugin activate woocommerce
for attempt in 1 2 3; do
    [ "$(wp option get stylesheet 2>/dev/null | tr -d '\r')" = saggar ] && break
    wp theme activate saggar
done
[ "$(wp option get stylesheet 2>/dev/null | tr -d '\r')" = saggar ] || { echo "Could not activate the saggar theme" >&2; exit 1; }
wp option update timezone_string Europe/London
wp rewrite structure '/%postname%/'

for step in setup-store setup-menus setup-emails setup-admin setup-polish; do
    wp eval-file "/scripts/$step.php"
done

if [ -d scripts/out/render ]; then
    wp eval-file /scripts/attach-renders.php
fi

wp rewrite flush
wp cache flush
echo "Saggar is ready at $WP_URL"
