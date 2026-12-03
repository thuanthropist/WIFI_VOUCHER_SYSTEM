# WiFi Voucher Billing System

A payment-triggered WiFi access system: a customer pays via mobile money (M-Pesa,
Airtel Money, Tigo Pesa) on a captive portal, and network access is granted
automatically — no attendant, no manual voucher handout.

The system is **vendor-agnostic by design**. Instead of integrating each router
brand's proprietary management API, every site's router/controller talks
standard **RADIUS** to a FreeRADIUS server, and FreeRADIUS reads/writes its
`radcheck` / `radreply` / `radacct` tables directly in this app's database.
Adding a new hardware brand means adding one `device_vendor` case for RADIUS
reply attributes ([GenerateVoucherJob.php](app/Jobs/GenerateVoucherJob.php)) —
never a new vendor SDK integration.

## Platform (multi-tenant SaaS)

Many WiFi businesses (tenants) run on one installation:

- **Sign up** at `/signup`: creates the business and its admin with a free
  trial (`SUBSCRIPTION_TRIAL_DAYS`, default 14). The admin adds staff under Users.
- **Isolation**: sites, plans, vouchers, payments, users and settings carry a
  `tenant_id`; the `BelongsToTenant` trait limits every query to the signed-in
  owner's business. RADIUS tables are shared, so router IPs are unique platform-wide.
- **Customer money goes straight to the owner**: each owner enters their own
  Selcom / ClickPesa / AzamPay keys in Settings. The platform's `.env` keys
  are never used for an owner's customers; an owner without a gateway can't sell.
- **Subscription plans** (Control center > Plans): price per site per month,
  site limit and free trial. New sign-ups get the first offered plan; the
  super admin can move a business to another plan.
- **Invoices**: `billing:invoices` (daily 08:00) raises next month's invoice a
  week before `paid_until` (active sites × plan price) and reminds the owner
  by SMS/email every 3 days until paid. Owners pay from Billing by mobile money
  through the platform's own `.env` gateway; the super admin can also mark an
  invoice paid by hand (cash/bank, with a note), change its amount, void it or
  send a reminder. Paying adds one month. After `paid_until` plus 3 days' grace
  the portal stops selling (sold vouchers keep working) until they pay.
- **Platform owner's own WiFi business**: the tenant with `is_platform`
  (existing data after migrating, or the seeded one) uses the `.env` gateway
  and is never billed.
- **Control center (super admin)** at `/super`: a separate account (`super_admins`
  table, `super` guard, own login and layout), never a WiFi business user.
  Dashboard, **Businesses** (create a business for a client, +1 month,
  suspend, **Open as owner**, **Manage**), **Invoices**, **Plans**, **Team**
  (add/edit/remove super admins, reset their 2FA), **Audit log** and **Settings**.
  **Manage** opens one business with tabs for its Overview (edit name,
  address, phone, plan, paid-until, status; or delete it with all its data,
  RADIUS logins and router entries, after typing its address), Dashboard,
  Plans, Sites, Vouchers, Staff and Settings: the same pages its own admins
  use, with full create/edit/delete, scoped to that business.
  Create one with `php artisan super:create you@example.com`. Migrating copies
  the old flagged platform admin over with the same email and password.
- **Control center security**: two-step sign in with an authenticator app is
  required (`SUPER_TWO_FACTOR=true`), with 8 one-time recovery codes. Optional
  IP allowlist (Control center > Settings): other IPs get a 404 and are logged.
  Lost phone: `php artisan super:create you@example.com --reset-2fa`.
  Locked out by the allowlist: `... --clear-ip-allowlist`.
- **Maintenance mode** (Control center > Settings): every portal and business
  admin shows your message; the control center and payment webhooks keep working.
- **Suspended businesses**: unpaid past the grace days, the admin panel shows a
  "pay to reopen" page and only Billing works; suspended by the platform,
  nothing works until reactivated. Sold vouchers keep working either way.
- **Own address per business**: set `TENANT_DOMAIN=wifi.co.tz` and a wildcard
  DNS record `*.wifi.co.tz`; each business then has `<slug>.wifi.co.tz/portal`
  (no `?site=` needed) and its staff sign in there. The control center and
  sign-up stay on the main domain. Server needs, once:
  - DNS: an `A` record `*.wifi.co.tz` (and `wifi.co.tz`) pointing at the server;
  - SSL: a **wildcard** certificate for `*.wifi.co.tz` (Let's Encrypt issues it
    with a DNS-01 challenge, e.g. `certbot certonly --manual --preferred-challenges dns -d 'wifi.co.tz' -d '*.wifi.co.tz'`,
    or your DNS provider's certbot plugin for automatic renewal);
  - web server `server_name wifi.co.tz *.wifi.co.tz;` (nginx) so every subdomain reaches Laravel.
  Then run `php artisan domains:check`: it resolves every business's subdomain,
  confirms it points at this server and opens its portal over HTTPS, failing on
  missing DNS, a wrong IP or a bad/expired/self-signed certificate.
- **Router walled garden**: in Sites, **Router setup** shows, per site, the
  portal address, the exact walled-garden lines (MikroTik: both the HTTP
  `walled-garden` and the HTTPS `walled-garden ip` entry) and the `login.html`
  redirect. Only the portal host needs to be open before payment: payment is a
  USSD prompt on the phone, and the portal loads no outside fonts or CDNs.
- **Portal**: `?site=<router IP>` picks the owner's plans, name, logo and colours.

## Architecture

```
Customer phone --> Captive portal (Livewire) --> PaymentService --> Mobile money gateway
                                                        |
                                                        v  webhook (signature-verified)
                                                  PaymentService::handleCallback()
                                                        |
                                                        v
                                              GenerateVoucherJob (queued)
                                                 |              |
                                                 v              v
                                        vouchers table    radcheck / radreply
                                                                  ^
                                                                  |
Router/Controller (any vendor) <-- RADIUS (auth+acct) --> FreeRADIUS 3.x
```

- **Billing tables** (`plans`, `payments`, `sites`, `vouchers`) live on the
  default database connection.
- **RADIUS tables** (`radcheck`, `radreply`, `radgroupcheck`, `radgroupreply`,
  `radusergroup`, `radacct`, `radpostauth`, `nas`) live on the `radius`
  connection (`config/database.php`), which defaults to the *same* database
  but can point at a dedicated `radius` DB via `RADIUS_DB_*` env vars.
- FreeRADIUS is **not** part of this codebase — it's an external service you
  point at this database. See [Configuring a site's router](#configuring-a-sites-routercontroller)
  below.

## Requirements

- PHP 8.2+
- MySQL/MariaDB
- Composer
- Node.js (for building portal/admin assets)
- FreeRADIUS 3.x (external, see below)

## Local setup

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
```

Edit `.env`: set `DB_*` to your MySQL instance, and `PAYMENT_GATEWAY` plus the
matching `SELCOM_*` / `CLICKPESA_*` / `AZAMPAY_*` credentials for whichever
mobile money aggregator you're integrating.

```bash
php artisan migrate
php artisan db:seed          # demo plans + a demo site + an admin login
php artisan storage:link
```

Run the app:

```bash
php artisan serve            # web app
php artisan queue:work       # processes GenerateVoucherJob after payment confirmation
php artisan reverb:start     # optional: real-time "payment confirmed" push (portal falls back to polling without it)
```

For scheduled cleanup/reporting to actually fire, add the standard Laravel
cron entry on your server:

```
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

Seeded admin login: `admin@wifi-billing.local` / `password` — **change this
immediately** in any non-local environment. There is no public sign-up page:
admins add staff accounts under `/admin/users`.

Run the tests (in-memory sqlite, never touches your MySQL data):

```bash
php artisan test
```

## Production deployment (Ubuntu example)

Shortcut: `deploy/server-setup.sh` does steps 1-3 plus nginx and FreeRADIUS on a
fresh Ubuntu VPS (see the top of the file), and `deploy/update.sh` ships later releases.

1. **Code and config**
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   cp .env.example .env && php artisan key:generate
   # set APP_ENV=production, APP_DEBUG=false, APP_URL=https://<portal-host>, DB_*, PAYMENT_GATEWAY + its keys
   php artisan migrate --force
   php artisan storage:link          # site logos are served from /storage
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
2. **Queue worker (required).** Vouchers are created by a queued job; without a
   worker, customers pay and never get connected. Supervisor example,
   `/etc/supervisor/conf.d/wifi-worker.conf`:
   ```ini
   [program:wifi-worker]
   command=php /var/www/wifi/artisan queue:work --sleep=1 --tries=3 --max-time=3600
   autostart=true
   autorestart=true
   user=www-data
   numprocs=1
   stdout_logfile=/var/www/wifi/storage/logs/worker.log
   ```
   Then `supervisorctl reread && supervisorctl update`. After each deploy run
   `php artisan queue:restart`.
3. **Scheduler (required).** Add to `crontab -u www-data -e`:
   ```
   * * * * * cd /var/www/wifi && php artisan schedule:run >> /dev/null 2>&1
   ```
4. **Webhook secrets (required).** Set `SELCOM_API_SECRET` /
   `CLICKPESA_WEBHOOK_SECRET` / `AZAMPAY_WEBHOOK_SECRET` for your gateway. With
   an empty secret every webhook is rejected, so payments never confirm.
   Give the gateway this callback URL: `https://<portal-host>/api/payments/callback/<selcom|clickpesa|azampay>`.
5. **Walled garden.** On each router allow unauthenticated clients to reach
   the portal host (and nothing else), e.g. MikroTik:
   `/ip hotspot walled-garden add dst-host=<portal-host>`.
6. **Instant disconnect (CoA).** Expired users are kicked off with a RADIUS
   Disconnect-Request on UDP 3799. MikroTik: `/radius incoming set accept=yes port=3799`,
   and allow UDP 3799 from the app server to the router.
7. **Off-server backups.** `mysqldump` must be installed on the server. To copy
   each nightly backup off the server, add an S3-compatible bucket (AWS S3,
   DigitalOcean Spaces, Backblaze B2, Cloudflare R2):
   ```bash
   composer require league/flysystem-aws-s3-v3 "^3.0"
   ```
   set `AWS_*` in `.env` and `BACKUP_DISK=s3`. Test with `php artisan backup:database`.
   Restore: `gunzip < file.sql.gz | mysql -u <user> -p <database>`.
8. **Alerts.** Set `ADMIN_REPORT_EMAIL` (and mail settings) so `monitor:health` can reach you.
9. **SMS (optional).** Set `BEEM_API_KEY`, `BEEM_SECRET_KEY`, `BEEM_SENDER_ID`
   to text each buyer their voucher code. Leave empty to disable.

## Key routes

| Route | Purpose |
|---|---|
| `GET /portal` | Captive portal (plan selection → phone number → payment → voucher). Routers should redirect unauthenticated clients here, appending `?site=<radius_nas_ip>`. |
| `POST /api/payments/initiate` | Starts a USSD/STK push charge. Throttled 6/min. |
| `POST /api/payments/callback/{gateway}` | Webhook the payment gateway calls back on. Signature-verified inside the gateway driver — **not** CSRF-protected (it's an API route with no session), don't add `web` middleware to it. |
| `GET /api/payments/{reference}/status` | Polling fallback for clients without a live websocket connection. |
| `GET /admin` | Dashboard: revenue, active sessions. Auth-protected. |
| `GET /admin/plans`, `/admin/sites`, `/admin/vouchers` | CRUD + history, auth-protected. |

## Swapping / adding a payment gateway

`PaymentGatewayManager` (`app/Services/PaymentGatewayManager.php`) resolves the
active driver from `PAYMENT_GATEWAY` in `.env`. Each driver
(`app/Services/PaymentGateways/*.php`) implements `PaymentGatewayContract`:
`initiate()`, `verifyWebhookSignature()`, `parseCallback()`. To add a fourth
aggregator, add its config block to `config/services.php`, a new driver class,
and a `create<Name>Driver()` method on the manager — nothing else changes.

## Configuring a site's router/controller

Every site needs two things: (1) FreeRADIUS pointed at this app's database,
and (2) the site's router registered as a RADIUS client with a shared secret
(done for you in `/admin/sites` — it writes both the `sites` row and the
matching `nas` table entry FreeRADIUS reads).

### 1. Point FreeRADIUS at this database

On the FreeRADIUS host, edit `mods-available/sql`:

```
sql {
    driver = "rlm_sql_mysql"
    dialect = "mysql"
    server = "<DB_HOST>"
    port = <DB_PORT>
    login = "<DB_USERNAME>"
    password = "<DB_PASSWORD>"
    radius_db = "<DB_DATABASE or RADIUS_DB_DATABASE>"
    read_clients = yes
    client_table = "nas"
}
```

Enable it:

```bash
ln -s ../mods-available/sql /etc/freeradius/3.0/mods-enabled/sql
```

In `sites-enabled/default`, make sure `sql` is uncommented inside the
`authorize {}`, `accounting {}`, and `post-auth {}` sections. Restart
FreeRADIUS (`systemctl restart freeradius`) after registering the first site,
since `read_clients = yes` loads NAS clients from the `nas` table at startup.

### 2. Register the site in `/admin/sites`

Fill in the router's management/RADIUS-source IP as **NAS IP**, pick the
**device vendor**, and save — a shared secret is auto-generated (stored
encrypted via Laravel's `encrypted` cast) and pushed into the `nas` table.

### 3. Configure the router itself

The shared secret and FreeRADIUS host/port (**1812/1813**, standard RADIUS
auth/accounting ports) are the only things that differ per vendor:

**MikroTik (RouterOS + Hotspot)**
```
/radius add service=hotspot address=<freeradius-host> secret=<shared-secret>
/ip hotspot profile set [find] use-radius=yes
```

**TP-Link Omada Controller**
Settings → Authentication → RADIUS Profile → add profile with the FreeRADIUS
host/port/secret, then set the site's Portal → Authentication Type to
"RADIUS" and select the profile.

To host the Omada controller on the same VPS, see `deploy/omada/docker-compose.yml`
(pin the same version as the controller the EAPs already use; open UDP 29810 and
TCP 29811-29816 to the internet, and 8043 only to your own IP).

**Ubiquiti UniFi Network**
Settings → Profiles → RADIUS → add server (host/port/secret). Under the
Guest Portal for the site, enable "RADIUS Authentication" and select the
profile.

**OpenWrt (CoovaChilli / wifidog captive portal)**
In `/etc/chilli/config`, set:
```
HS_RADIUS=<freeradius-host>
HS_RADSECRET=<shared-secret>
HS_UAMHOMEPAGE=https://<this-app-host>/portal?site=<this NAS's IP>
```

Whatever the vendor, the RADIUS reply attributes actually enforcing the
voucher (`Session-Timeout`, plus bandwidth: `Mikrotik-Rate-Limit` for
MikroTik, `WISPr-Bandwidth-Max-Up/Down` elsewhere) are already written by
`GenerateVoucherJob` at voucher-generation time — no per-vendor code runs at
authentication time, only at provisioning time.

### 4. Clients page: block devices, extend vouchers

`/admin/clients` lists devices online now, sessions from the last 24 hours, and
every device that opened the portal (voucher or not). Owners can disconnect a
device, end or extend its voucher, and block its MAC.

Blocking is enforced by FreeRADIUS. Install the policy once:

```bash
cp deploy/freeradius/wifi_block_mac /etc/raddb/policy.d/      # Ubuntu: /etc/freeradius/3.0/policy.d/
# add the line  wifi_block_mac  as the first line inside  authorize {  in sites-enabled/default
radiusd -XC && systemctl restart radiusd
```

Devices are recorded from the MAC the router passes to the portal: Omada sends
`clientMac` itself; on MikroTik, link the hotspot login page to the portal with
`&mac=$(mac)`.

## Scheduled tasks

| Command | Schedule | Purpose |
|---|---|---|
| `radius:sync-voucher-sessions` | every 5 min | Promotes `unused` → `active` when `radacct` shows the voucher was redeemed; flips `active` → `expired` once the plan's connected-time budget elapses. |
| `radius:cleanup-expired-sessions` | every 5 min | Disconnects still-online expired users (RADIUS Disconnect-Request) and deletes their `radcheck`/`radreply` rows so they can never authenticate again. |
| `monitor:health` | every 5 min | Emails `ADMIN_REPORT_EMAIL` (and SMSes the support phone, if Beem is set) when the queue worker is stuck, a paid customer has no voucher, or jobs are failing. Each alert at most once an hour. |
| `backup:database` | daily 02:30 | `mysqldump` → `storage/app/backups/*.sql.gz` (keeps 14) and copies it to `BACKUP_DISK`. Alerts the admin on failure. |
| `maintenance:prune` | hourly | Marks payments still `pending` after 30 min as `failed`; deletes `radpostauth` logs older than 30 days. |
| `vouchers:cleanup-expired` | daily 00:10 | Expires vouchers that were never redeemed before their deadline. |
| `reports:daily-revenue` | daily 06:00 | Emails `ADMIN_REPORT_EMAIL` a revenue/voucher summary for the previous day (skipped if unset). |

Disconnect-Request needs the router to accept CoA (see deployment step 6).
Where it doesn't, the NAS still cuts the connection once `Session-Timeout`
elapses, and the revoked credentials can't be reused.

## Security notes

- Site RADIUS shared secrets are encrypted at rest (`Site::$casts['shared_secret'] = 'encrypted'`).
- Payment webhooks are verified via each gateway's HMAC signature scheme
  inside its driver (`verifyWebhookSignature()`) — never trusted on
  Content-Type/IP alone. An unset secret rejects every webhook, and a
  callback can only settle a payment started on that same gateway.
- Each phone number gets at most 3 payment prompts per 10 minutes, so the
  portal can't be used to spam USSD prompts at someone else's phone.
- Payment confirmation is atomic: duplicate webhooks issue one voucher.
- There is no public registration; staff accounts are created by an admin.
- `/api/payments/initiate` is throttled (6/min); the callback route is
  throttled separately (60/min) since gateways may retry.
- Vouchers are single-use (one `radcheck` row per voucher code) and
  time-bound (`Session-Timeout` reply attribute + the scheduled expiry sweep).
