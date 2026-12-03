#!/usr/bin/env bash
# Ship the latest code. Run as root on the server, e.g. CyberPanel:
#   APP_DIR=/home/mandray-codex.tech/public_html/wifi APP_USER=mandr6047 PHP=/usr/local/lsws/lsphp82/bin/php WORKER=wifi-worker bash deploy/update.sh
set -euo pipefail
APP_DIR=${APP_DIR:-/var/www/wifi}
APP_USER=${APP_USER:-www-data}
PHP=${PHP:-php8.3}
WORKER=${WORKER:-} # systemd unit of the queue worker; empty = supervisor/queue:restart only
cd "$APP_DIR"
art() { sudo -u "$APP_USER" "$PHP" artisan "$@"; }

art down --retry=15
trap 'art up' EXIT
git -c safe.directory="$APP_DIR" pull -q --ff-only # root updating a folder the site user owns
"$PHP" "$(command -v composer)" install --no-dev --optimize-autoloader --no-interaction -q
npm ci --silent && npm run build --silent
chown -R "$APP_USER:$APP_USER" "$APP_DIR"
art migrate --force
art optimize
art queue:restart
[ -n "$WORKER" ] && systemctl restart "$WORKER"
echo "Deployed $(git -c safe.directory="$APP_DIR" log -1 --format='%h %s')"
