# VTBTS — Vehicle / Transport Booking & Tracking System

> **MIT4301 — Independent Study**
> Submitted by **J. A. C. U. S. Jayasuriya** (Index No. **24550299**)
> Master of Information Technology

A role-based web application that manages shared organisational vehicles,
driver assignments, trip logs, maintenance schedules, and live GPS tracking
from X2150 GSM IoT devices.

---

## 1. Live demo

```
http://13.140.160.138:3011
```

| Role          | Email              | Password    |
| ------------- | ------------------ | ----------- |
| Administrator | admin@vtbts.lk     | admin123    |
| Driver        | driver@vtbts.lk    | driver123   |
| Driver        | driver2@vtbts.lk   | driver123   |
| Requester     | staff@vtbts.lk     | staff123    |
| Requester     | fonseka@vtbts.lk   | staff123    |

---

## 2. Technology stack

| Layer            | Technology                                          |
| ---------------- | --------------------------------------------------- |
| Presentation     | HTML5 + Bootstrap 5 + Bootstrap Icons + vanilla JS  |
| Live map         | Leaflet 1.9 (OpenStreetMap tiles, no API key)       |
| Application      | PHP 8.3 (MVC, PDO)                                  |
| Data             | MySQL 8.0                                           |
| Dev server       | PHP built-in server on port **3011**                |

Satisfies the proposal’s stated stack: HTML / CSS / PHP / JavaScript /
Bootstrap / MySQL.

---

## 3. Project layout (MVC)

```
/var/www/sanda_msc/
├── app/
│   ├── Core/              Autoloader, Router, Controller, Database (PDO), Auth, Flash, View
│   ├── Controllers/       Home, Auth, Dashboard, Vehicle, Driver, Booking,
│   │                      Trip, Maintenance, Report, Notification, Gps, Error
│   ├── Models/            User, Vehicle, Driver, Booking, TripLog,
│   │                      Maintenance, Notification, Device, GpsLog
│   └── Views/             layouts/, home/, auth/, dashboard/, vehicles/,
│                          drivers/, bookings/, trips/, maintenance/,
│                          reports/, notifications/, gps/, errors/
├── config/
│   └── config.php         DB credentials + app metadata
├── public/                Web root
│   ├── index.php          Front controller (routes defined here)
│   ├── router.php         PHP built-in server static-asset passthrough
│   ├── .htaccess          Apache rewrite (for later XAMPP deployment)
│   └── assets/{css,js}/
├── sql/
│   ├── schema.sql         3NF schema mirroring Portfolio Chapter 1 §3.4 ERD
│   └── seed.sql           Demo users + vehicles + bookings + devices
├── logs/
│   ├── server.log         PHP dev server stdout/stderr
│   └── gps.log            Append-only raw X2150 payload audit log
├── Portfolio_Chapter_1_24550299.pdf
├── Project_Proposal_24550299.pdf
└── README.md              (this file)
```

### Request flow

```
Browser ──► public/index.php (front controller)
            │
            └─► App\Core\Router  →  matches route to Controller@method
                                     │
                                     ├─► Models (PDO prepared statements)
                                     └─► View (Bootstrap template under app/Views/…)
```

### Autoloader
`App\…` classes are autoloaded by path (`app/Core/Autoloader.php`), so there
is no Composer dependency.

---

## 4. Database

**DB name:** `vtbts`  **User:** `vtbts`  **Password:** `YOUR_DB_PASSWORD`

### Schema (abridged — see `sql/schema.sql` for full DDL)

| Table                   | Purpose                                                 |
| ----------------------- | ------------------------------------------------------- |
| `users`                 | Accounts (bcrypt), role = Requester / Driver / Administrator |
| `drivers`               | Driver profile (licence no., expiry, availability)      |
| `vehicles`              | Fleet (reg_no, make, model, odometer, status)           |
| `bookings`              | Booking requests + lifecycle status + driver assignment |
| `trip_logs`             | Append-only trip-completion data (odometer, fuel)       |
| `maintenance_schedules` | Date-OR-mileage service schedules + alerts              |
| `maintenance_records`   | Completed service history                               |
| `notifications`         | In-app notifications per user                           |
| `devices`               | X2150 trackers linked to a vehicle (MAC id + API key)   |
| `gps_logs`              | GPS points pushed by IoT devices                        |

### Create / load commands

```bash
# One-off: create the DB and user
sudo mysql -e "CREATE DATABASE IF NOT EXISTS vtbts CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo mysql -e "CREATE USER IF NOT EXISTS 'vtbts'@'localhost' IDENTIFIED BY 'YOUR_DB_PASSWORD';"
sudo mysql -e "GRANT ALL PRIVILEGES ON vtbts.* TO 'vtbts'@'localhost'; FLUSH PRIVILEGES;"

# Load / reload schema + seed
cd /var/www/sanda_msc
mysql vtbts < sql/schema.sql
mysql vtbts < sql/seed.sql
```

### Sanity check

```bash
mysql vtbts -e "SELECT COUNT(*) users FROM users; SELECT COUNT(*) vehicles FROM vehicles;
                SELECT COUNT(*) bookings FROM bookings; SELECT COUNT(*) devices FROM devices;"
```

---

## 5. Running the application

### Start (dev)

```bash
php -S 0.0.0.0:3011 -t /var/www/sanda_msc/public /var/www/sanda_msc/public/router.php
```

Running in the background with logs:

```bash
nohup php -S 0.0.0.0:3011 \
     -t /var/www/sanda_msc/public /var/www/sanda_msc/public/router.php \
     > /var/www/sanda_msc/logs/server.log 2>&1 &
```

### Stop

```bash
pkill -f 'php -S 0.0.0.0:3011'
```

### Check status

```bash
pgrep -af 'php -S 0.0.0.0:3011'
ss -tlnp | grep ':3011'
curl -s -o /dev/null -w "HTTP %{http_code}\n" http://127.0.0.1:3011/
```

### Open the firewall (one-off)

```bash
sudo ufw allow 3011/tcp comment 'VTBTS PHP app'
sudo ufw status
```

> If the server is on **AWS** (IP range `13.140.x.x` is AWS Tokyo), also add
> an **inbound rule** to the EC2 Security Group:
> Type = *Custom TCP*, Port = **3011**, Source = `0.0.0.0/0` (or your IP).

---

## 6. Routes

| Method        | Path                            | Role         | Purpose                                   |
| ------------- | ------------------------------- | ------------ | ----------------------------------------- |
| GET           | `/`                             | public       | Landing page                              |
| GET           | `/about`                        | public       | Project background                        |
| GET / POST    | `/login`                        | public       | Sign-in                                   |
| GET / POST    | `/register`                     | public       | Sign-up                                   |
| GET           | `/logout`                       | any          | Sign out                                  |
| GET           | `/dashboard`                    | any          | Role-aware dashboard                      |
| GET           | `/vehicles`                     | Admin        | Vehicle list                              |
| GET / POST    | `/vehicles/new`                 | Admin        | Add vehicle                               |
| GET / POST    | `/vehicles/{id}/edit`           | Admin        | Edit vehicle                              |
| GET           | `/drivers`                      | Admin        | Driver list                               |
| GET / POST    | `/drivers/new`                  | Admin        | Create driver profile                     |
| GET / POST    | `/drivers/{id}/edit`            | Admin        | Edit driver                               |
| GET           | `/bookings[?status=…]`          | Admin        | All bookings (filterable)                 |
| GET           | `/bookings/mine`                | Requester    | My bookings                               |
| GET / POST    | `/bookings/new`                 | Req./Admin   | New booking (server-side conflict check)  |
| GET           | `/bookings/{id}`                | any          | Booking detail                            |
| POST          | `/bookings/{id}/approve`        | Admin        | Approve                                   |
| POST          | `/bookings/{id}/reject`         | Admin        | Reject with reason                        |
| GET / POST    | `/bookings/{id}/assign`         | Admin        | Pick a free, licensed driver              |
| POST          | `/bookings/{id}/start`          | Driver       | Mark trip In Progress                     |
| POST          | `/bookings/{id}/cancel`         | Req./Admin   | Cancel                                    |
| GET           | `/assignments`                  | Driver       | My assignments                            |
| GET / POST    | `/trip_log` or `/bookings/{id}/log` | Driver   | Submit append-only trip log               |
| GET           | `/maintenance`                  | Admin        | Schedules + service history               |
| GET / POST    | `/maintenance/new`              | Admin        | Add schedule (date OR mileage OR both)    |
| POST          | `/maintenance/{id}/done`        | Admin        | Mark complete                             |
| GET           | `/reports`                      | Admin        | Utilisation chart + breakdowns            |
| GET           | `/reports/utilisation.csv`      | Admin        | CSV export                                |
| GET           | `/notifications`                | any          | In-app notifications                      |
| POST          | `/notifications/read`           | any          | Mark all read                             |
| **POST / GET**| **`/gps`**                      | **IoT**      | **X2150 ingestion endpoint**              |
| GET           | `/tracking`                     | Admin        | Live map (Leaflet, 15 s auto-refresh)     |
| GET           | `/devices`                      | Admin        | Registered trackers                       |
| GET           | `/api/positions`                | Admin        | JSON latest fix per device                |

---

## 7. IoT endpoint — X2150 GPS trackers

### 7.1  Payload spec (vendor doc)

```jsonc
POST /gps
Content-Type: application/json
{
  "id":  "009BFEC1",        // MAC / slave ID (string)
  "ts":  1786616856,        // GSM-side UNIX timestamp (int)
  "data": [                 // array of GPS fixes (may be empty)
    { "ts": 1786616810, "la": 6.82924, "lo": 79.96832, "spd": 0.0,  "dir": 0 },
    { "ts": 1786616824, "la": 6.82924, "lo": 79.96832, "spd": 12.4, "dir": 45 }
  ]
}
```

Fields per fix: `ts` (UNIX s), `la` (lat −90…90), `lo` (lon −180…180),
`spd` (km/h), `dir` (deg 0…360).

### 7.2  Response

```json
{ "status": "ok", "device": "009BFEC1", "accepted": 2, "rejected": 0, "batches": 2 }
```

Error cases:

| Response                                     | HTTP | When                        |
| -------------------------------------------- | ---- | --------------------------- |
| `{"status":"error","reason":"empty_payload"}`  | 400  | No body / no `payload=…` arg |
| `{"status":"error","reason":"invalid_json"}`   | 400  | Bad JSON / missing `id`     |
| `{"status":"error","reason":"unknown_device"}` | 404  | MAC not in `devices` table  |
| `{"status":"error","reason":"device_inactive"}`| 403  | Device is deactivated       |
| `{"status":"error","reason":"bad_api_key"}`    | 401  | `X-API-Key` / `?key=` mismatch |

### 7.3  Seeded devices

| MAC id     | Vehicle   | API key        |
| ---------- | --------- | -------------- |
| 009BFEC1   | VBX-1234  | devkey-9BFEC1  |
| 009C7FB8   | VBX-5508  | devkey-9C7FB8  |
| 00848AE9   | VBX-7012  | devkey-848AE9  |

### 7.4  curl recipes

**POST (preferred — the vendor-standard shape):**

```bash
curl -X POST http://13.140.160.138:3011/gps \
     -H 'Content-Type: application/json' \
     -H 'X-API-Key: devkey-9BFEC1' \
     -d '{
       "id":"009BFEC1",
       "ts":1786616856,
       "data":[
         {"ts":1786616810,"la":6.82924,"lo":79.96832,"spd":0.0,"dir":0},
         {"ts":1786616824,"la":6.82954,"lo":79.96870,"spd":12.4,"dir":45}
       ]
     }'
```

**POST empty heartbeat (device alive, no fixes):**

```bash
curl -X POST http://13.140.160.138:3011/gps \
     -H 'Content-Type: application/json' \
     -d '{"id":"009C7FB8","ts":1786610500,"data":[]}'
```

**GET fallback — for GSM modules that can only issue AT-command GETs:**

```bash
PAYLOAD='{"id":"00848AE9","ts":1786616856,"data":[{"ts":1786616810,"la":6.829,"lo":79.968,"spd":5.7,"dir":10}]}'
ENC=$(python3 -c "import urllib.parse,sys;print(urllib.parse.quote(sys.argv[1]))" "$PAYLOAD")

curl "http://13.140.160.138:3011/gps?key=devkey-848AE9&payload=$ENC"
```

**Live positions JSON (requires admin cookie — see §9):**

```bash
curl -b cookies.txt http://13.140.160.138:3011/api/positions | jq .
```

### 7.5  Raw audit log

Every incoming payload is appended to `logs/gps.log`:

```
[2026-10-20T19:03:46+05:30] 127.0.0.1 {"id":"009BFEC1","ts":1786616856,"data":[…]}
```

`tail -f /var/www/sanda_msc/logs/gps.log` while testing.

---

## 8. Smoke-test cookbook

### 8.1 Public pages

```bash
BASE=http://127.0.0.1:3011

curl -s -o /dev/null -w "GET /         %{http_code}\n" $BASE/
curl -s -o /dev/null -w "GET /about    %{http_code}\n" $BASE/about
curl -s -o /dev/null -w "GET /login    %{http_code}\n" $BASE/login
curl -s -o /dev/null -w "GET /register %{http_code}\n" $BASE/register
curl -s -o /dev/null -w "GET /missing  %{http_code}\n" $BASE/missing
curl -s -o /dev/null -w "GET /assets/css/app.css %{http_code}\n" $BASE/assets/css/app.css
```

Expected: `200 / 200 / 200 / 200 / 404 / 200`.

### 8.2 Login flow (admin)

```bash
BASE=http://127.0.0.1:3011
CJ=/tmp/vt_cookies.txt
rm -f $CJ

# 1. Pull a CSRF token
CSRF=$(curl -s -c $CJ $BASE/login \
       | grep -oE 'name="csrf" value="[^"]+"' | head -1 \
       | sed 's/.*value="//;s/"$//')

# 2. Submit the form
curl -s -b $CJ -c $CJ -L -o /dev/null \
     -w "login HTTP %{http_code} url=%{url_effective}\n" \
     -d "csrf=$CSRF&email=admin@vtbts.lk&password=admin123" \
     $BASE/login

# 3. Now admin-only pages work
for p in /dashboard /vehicles /drivers /bookings /maintenance /reports /tracking; do
  printf "  %-14s " $p
  curl -s -b $CJ -o /dev/null -w "%{http_code}\n" $BASE$p
done
```

### 8.3 Access control

```bash
# Driver attempting an admin-only page should 302 to /dashboard
BASE=http://127.0.0.1:3011
CJ=/tmp/vt_cookies.txt
rm -f $CJ
CSRF=$(curl -s -c $CJ $BASE/login | grep -oE 'name="csrf" value="[^"]+"' | head -1 | sed 's/.*value="//;s/"$//')
curl -s -b $CJ -c $CJ -L -o /dev/null -w "driver login %{http_code}\n" \
     -d "csrf=$CSRF&email=driver@vtbts.lk&password=driver123" $BASE/login
curl -s -b $CJ -o /dev/null -w "driver → /vehicles %{http_code}\n" $BASE/vehicles  # expect 302
```

### 8.4 IoT ingestion end-to-end

```bash
BASE=http://127.0.0.1:3011
TS=$(date +%s); TS1=$((TS-30)); TS2=$((TS-15))

curl -s -X POST $BASE/gps \
  -H 'Content-Type: application/json' \
  -H 'X-API-Key: devkey-9BFEC1' \
  -d "{\"id\":\"009BFEC1\",\"ts\":$TS,\"data\":[
      {\"ts\":$TS1,\"la\":6.82924,\"lo\":79.96832,\"spd\":0.0,\"dir\":0},
      {\"ts\":$TS2,\"la\":6.82954,\"lo\":79.96870,\"spd\":12.4,\"dir\":45}
    ]}"

mysql vtbts -e "SELECT g.gps_id,v.reg_no,g.lat,g.lon,g.speed_kmh,g.direction_deg,g.gps_ts
                FROM gps_logs g LEFT JOIN vehicles v ON v.vehicle_id=g.vehicle_id
                ORDER BY g.gps_id DESC LIMIT 5;"
```

### 8.5 External reachability

```bash
curl -s -o /dev/null -w "external HTTP %{http_code} time=%{time_total}s\n" \
     --connect-timeout 8 http://13.140.160.138:3011/
```

---

## 9. Security & conventions

* **Auth**: bcrypt (`password_hash` / `password_verify`), session regeneration on login,
  logout clears session + cookie.
* **CSRF**: every POST form carries `name="csrf"` validated by
  `Controller::csrfCheck()`.
* **Role gating**: `Controller::requireRole([…])` — Admin / Driver /
  Requester enforced server-side (never only in the UI).
* **SQL**: all queries use **PDO prepared statements** via
  `App\Core\Database`. No string concatenation.
* **Booking conflicts**: computed server-side in SQL (see
  `Booking::hasConflict`) against statuses `Approved`, `Driver Assigned`,
  `In Progress`.
* **Trip logs**: append-only in `trip_logs` — no update / delete routes.
* **IoT API key**: optional per-device `X-API-Key` header or `?key=…` query
  param; validated with `hash_equals`.

---

## 10. Troubleshooting

| Symptom                                           | Fix                                                        |
| ------------------------------------------------- | ---------------------------------------------------------- |
| `curl 13.140.160.138:3011` hangs from laptop      | Open UFW: `sudo ufw allow 3011/tcp`; also open the AWS Security Group inbound rule for TCP 3011. |
| `DB connection failed`                            | `sudo mysql -e "SHOW DATABASES"` to confirm `vtbts` exists; re-run §4 commands. |
| “Invalid CSRF token.” after a long session        | Reload the form — the token is regenerated per session.    |
| GPS points not appearing on the map               | Check `logs/gps.log` for the raw payload; verify the `id` is in `devices.mac_id`. |
| 403 Forbidden on `/bookings/{id}`                 | Requesters can only view their own bookings; use the admin account. |
| Trip-log start odometer rejected                  | Must be `>=` vehicle’s current odometer. See `/vehicles` row. |

---

## 11. Change log

| Date         | Change                                                      |
| ------------ | ----------------------------------------------------------- |
| 2026-10-20   | Initial MVC build, MySQL schema, IoT `/gps` endpoint, live tracking map, UFW rule for port 3011. |

---

## 12. References

* **Project Proposal** — `Project_Proposal_24550299.pdf` (same directory)
* **Portfolio Chapter 1** — `Portfolio_Chapter_1_24550299.pdf` (requirements,
  use cases, UML class/state diagrams, ERD, wireframes)
* X2150 Data Format Specification V0101 (vendor doc)
* PHP Manual — <https://www.php.net/manual/en/>
* MySQL 8.0 Reference Manual — <https://dev.mysql.com/doc/refman/8.0/en/>
* Bootstrap 5 — <https://getbootstrap.com/docs/5.3/>
* Leaflet — <https://leafletjs.com/>
