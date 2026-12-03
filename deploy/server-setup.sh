#!/usr/bin/env bash
# One-time setup on an Ubuntu 22.04/24.04 VPS. Run as root:
#   DOMAIN=wifi.example.com bash server-setup.sh [database.sql.gz]
# Needs /root/.env.production (DB_PASSWORD: letters and numbers only).
# Safe to run again. It never enables the firewall or touches other nginx sites.
set -euo pipefail

DOMAIN=${DOMAIN:?set DOMAIN, e.g. DOMAIN=wifi.example.com}
APP_DIR=${APP_DIR:-/var/www/wifi}
BRANCH=${BRANCH:-main}
REPO=${REPO:-https://github.com/thuanthropist/WIFI_VOUCHER_SYSTEM.git}
ENV_FILE=${ENV_FILE:-/root/.env.production}
DUMP=${1:-}
PHP=8.3

[ "$(id -u)" = 0 ] || { echo "Run as root"; exit 1; }
[ -f "$ENV_FILE" ] || { echo "Upload .env.production to $ENV_FILE first"; exit 1; }
grep -q CHANGE_ME "$ENV_FILE" && echo "WARNING: $ENV_FILE still has CHANGE_ME values"
envget() { grep -E "^$1=" "$ENV_FILE" | tail -1 | cut -d= -f2- | tr -d '"'; }
DB_NAME=$(envget DB_DATABASE); DB_USER=$(envget DB_USERNAME); DB_PASS=$(envget DB_PASSWORD)
[[ "$DB_PASS" =~ ^[A-Za-z0-9]{12,}$ ]] || { echo "DB_PASSWORD must be 12+ letters/numbers"; exit 1; }
systemctl is-active --quiet apache2 && { echo "apache2 is using port 80: stop it or move this site behind it"; exit 1; }

echo "== Packages"
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
apt-get install -yq software-properties-common curl git unzip nginx supervisor certbot python3-certbot-nginx freeradius freeradius-mysql
# Keep an existing MariaDB/MySQL: installing the other one would replace it.
command -v mysql >/dev/null || apt-get install -yq mysql-server
command -v mysqldump >/dev/null || apt-get install -yq mysql-client
if ! command -v php$PHP >/dev/null; then add-apt-repository -y ppa:ondrej/php && apt-get update -q; fi
apt-get install -yq php$PHP-fpm php$PHP-cli php$PHP-mysql php$PHP-mbstring php$PHP-xml php$PHP-curl php$PHP-zip php$PHP-bcmath php$PHP-intl php$PHP-gd
[ -x /usr/local/bin/composer ] || curl -sS https://getcomposer.org/installer | php$PHP -- --install-dir=/usr/local/bin --filename=composer
command -v node >/dev/null || { curl -fsSL https://deb.nodesource.com/setup_20.x | bash - && apt-get install -yq nodejs; }

echo "== Database"
mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
SQL
if [ -n "$DUMP" ]; then
  [ "$(mysql -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$DB_NAME'")" = 0 ] \
    || { echo "$DB_NAME is not empty: refusing to import over it"; exit 1; }
  gunzip < "$DUMP" | mysql "$DB_NAME"
fi

echo "== Code"
git config --global --add safe.directory "$APP_DIR"
if [ -d "$APP_DIR/.git" ]; then
  git -C "$APP_DIR" fetch -q origin && git -C "$APP_DIR" checkout -q "$BRANCH" && git -C "$APP_DIR" pull -q --ff-only
else
  git clone -q -b "$BRANCH" "$REPO" "$APP_DIR"
fi
install -m 640 "$ENV_FILE" "$APP_DIR/.env"
cd "$APP_DIR"
php$PHP /usr/local/bin/composer install --no-dev --optimize-autoloader --no-interaction -q
npm ci --silent && npm run build --silent
chown -R www-data:www-data "$APP_DIR"
art() { sudo -u www-data php$PHP artisan "$@"; }
art migrate --force
art storage:link || true
art optimize

echo "== Web server"
cat > /etc/nginx/sites-available/wifi <<NGINX
server {
    listen 80;
    server_name $DOMAIN *.$DOMAIN;
    root $APP_DIR/public;
    index index.php;
    client_max_body_size 5m;
    add_header X-Content-Type-Options nosniff;

    location / { try_files \$uri \$uri/ /index.php?\$query_string; }
    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php$PHP-fpm.sock;
    }
    location ~ /\.(?!well-known) { deny all; }
}
NGINX
ln -sf /etc/nginx/sites-available/wifi /etc/nginx/sites-enabled/wifi
nginx -t && systemctl reload nginx

echo "== Queue worker and scheduler"
cat > /etc/supervisor/conf.d/wifi-worker.conf <<CONF
[program:wifi-worker]
command=php$PHP $APP_DIR/artisan queue:work --sleep=1 --tries=3 --max-time=3600
user=www-data
autostart=true
autorestart=true
stopwaitsecs=60
stdout_logfile=$APP_DIR/storage/logs/worker.log
redirect_stderr=true
CONF
supervisorctl reread && supervisorctl update
echo "* * * * * www-data cd $APP_DIR && php$PHP artisan schedule:run >> /dev/null 2>&1" > /etc/cron.d/wifi-scheduler

echo "== FreeRADIUS"
RAD=/etc/freeradius/3.0
cat > $RAD/mods-available/sql <<RADSQL
sql {
    dialect = "mysql"
    driver = "rlm_sql_\${dialect}"
    mysql { warnings = auto }
    server = "localhost"
    port = 3306
    login = "$DB_USER"
    password = "$DB_PASS"
    radius_db = "$DB_NAME"
    acct_table1 = "radacct"
    acct_table2 = "radacct"
    postauth_table = "radpostauth"
    authcheck_table = "radcheck"
    groupcheck_table = "radgroupcheck"
    authreply_table = "radreply"
    groupreply_table = "radgroupreply"
    usergroup_table = "radusergroup"
    delete_stale_sessions = yes
    read_clients = yes
    client_table = "nas"
    group_attribute = "SQL-Group"
    pool {
        start = 0
        min = 0
        max = 10
        spare = 3
        uses = 0
        retry_delay = 30
        lifetime = 0
        idle_timeout = 60
    }
    \$INCLUDE \${modconfdir}/\${.:name}/main/\${dialect}/queries.conf
}
RADSQL
chgrp freerad $RAD/mods-available/sql && chmod 640 $RAD/mods-available/sql
ln -sf ../mods-available/sql $RAD/mods-enabled/sql
# Devices an owner blocks on the Clients page are refused at that owner's routers.
install -m 640 -g freerad "$APP_DIR/deploy/freeradius/wifi_block_mac" $RAD/policy.d/wifi_block_mac
grep -q wifi_block_mac $RAD/sites-enabled/default || sed -i '0,/^authorize {/s//authorize {
	wifi_block_mac/' $RAD/sites-enabled/default
freeradius -C >/dev/null && systemctl restart freeradius && systemctl enable -q freeradius

if ufw status | grep -q "Status: active"; then
  ufw allow 'Nginx Full' && ufw allow 1812/udp && ufw allow 1813/udp
fi

cat <<DONE

Done. Remaining steps:
 1. DNS: A records for $DOMAIN and *.$DOMAIN -> this server's IP.
 2. HTTPS (one certificate for every business subdomain; certbot asks you to add a TXT record):
      certbot -a manual -i nginx --preferred-challenges dns -d $DOMAIN -d '*.$DOMAIN'
    Manual certificates do not renew themselves: repeat this every ~80 days.
 3. No database imported? Create the control-center login:
      cd $APP_DIR && sudo -u www-data php$PHP artisan super:create
 4. Check: cd $APP_DIR && sudo -u www-data php$PHP artisan domains:check
 5. Open UDP 1812/1813 (and 3799 outbound to routers) in your VPS provider's firewall too.
DONE
