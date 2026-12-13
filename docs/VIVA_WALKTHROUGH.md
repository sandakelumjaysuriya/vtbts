# VTBTS - Viva Walkthrough

A plain-language tour of your own project. Read it once tonight, skim it
again tomorrow morning. Every section ends with **"what to say if asked"**.

---

## 1. One-line description

> "VTBTS is a PHP + MySQL web application that lets an organisation manage
> shared vehicles - requesting a vehicle, approving the request, assigning
> a driver, logging the trip, and tracking maintenance - from one place."

If they ask what makes it interesting, add:
> "It also ingests live GPS from X2150 IoT trackers over GSM and shows
> every fitted vehicle on a live map."

---

## 2. The big picture

You built a **three-tier web application** using the **MVC pattern**:

```
Browser (Bootstrap 5 pages)
        |  HTTP requests
        v
PHP 8 application
        |  SQL (PDO, prepared statements)
        v
MySQL 8 database
```

- **Browser (presentation tier)** - the HTML pages the user sees. Nothing
  smart happens here; forms submit back to PHP.
- **PHP (application tier)** - the brain. All business rules live here
  (who can see what, can this booking be created, is this driver's licence
  valid for the trip window).
- **MySQL (data tier)** - stores everything permanently.

### What to say if asked "why three-tier?"

> "It separates concerns. The browser doesn't trust the user, the server
> doesn't trust the browser, and the database only answers questions the
> server asks. If I add a mobile app tomorrow, the PHP layer stays the same."

---

## 3. What MVC means in your code

MVC = **Model, View, Controller**. One folder per letter:

| Folder | What's in it | Analogy |
|---|---|---|
| `app/Models/` | Classes that talk to the database | The librarian - fetches and files rows |
| `app/Views/` | HTML templates that render pages | The front counter - what the user sees |
| `app/Controllers/` | Classes that handle a request | The clerk - reads the request, calls the librarian, hands a page to the counter |
| `app/Core/` | Framework pieces you wrote yourself (Router, Database, Auth...) | The plumbing of the whole building |

### Example: when a user clicks "Vehicles"

1. Browser asks for `GET /vehicles`.
2. `public/index.php` (the front controller) maps that URL to `VehicleController@index`.
3. The controller calls `Vehicle::all()` (a Model method) which runs
   `SELECT * FROM vehicles`.
4. The controller hands those rows to `app/Views/vehicles/index.php` (a View)
   which prints the table HTML.
5. The browser renders it.

### What to say if asked "which framework are you using?"

> "No framework. I wrote the Router and Autoloader by hand - I wanted to
> understand how they work, not just use Laravel. The whole framework
> layer is in `app/Core/` and it is about 150 lines."

---

## 4. Tour of the files

### `public/` - the front door

| File | What it does |
|---|---|
| `index.php` | The **front controller**. Every request lands here. Defines all routes and dispatches to the right controller. |
| `router.php` | Tiny helper for PHP's built-in web server so it serves `/assets/*.css` directly and sends everything else to `index.php`. |
| `assets/css/app.css` | Custom styles on top of Bootstrap (KPI cards, hero section, map, etc.). |
| `assets/js/app.js` | A few small helpers (auto-dismiss alerts etc.). |

### `app/Core/` - the plumbing you wrote

| File | What it does | Lines |
|---|---|---|
| `Autoloader.php` | PHP's `spl_autoload_register`. Converts `\App\Models\Vehicle` to `app/Models/Vehicle.php`. | 17 |
| `Router.php` | Takes a URL and HTTP verb and dispatches to `Controller@method`. Supports `{id}` placeholders. | 57 |
| `Database.php` | Thin wrapper over PDO. Exposes `all()`, `one()`, `scalar()`, `insert()`, `update()`, `delete()`. | 80 |
| `Auth.php` | Login, logout, "who is logged in" helpers using `password_verify()` and sessions. | 34 |
| `Controller.php` | Base class all controllers extend. Provides `view()`, `redirect()`, `json()`, `csrfCheck()`, `requireRole()`. | 82 |
| `View.php` | Static helpers used in views: `e()` (escape), `csrf()`, `fmtDt()`, `badge()`. | 54 |
| `Flash.php` | Session-based one-shot messages (the green/red toast you see after an action). | 18 |

### `app/Models/` - talks to MySQL

| File | Table | Main methods |
|---|---|---|
| `User.php` | `users` | `findByEmail`, `create`, `unreadCount` |
| `Vehicle.php` | `vehicles` | `all`, `find`, `create`, `update`, `delete`, `hasHistory`, `setStatus`, `setOdometer` |
| `Driver.php` | `drivers` + joins `users` | `all`, `find`, `availableFor`, `create`, `update`, `delete`, `hasHistory` |
| `Booking.php` | `bookings` | `all`, `find`, `create`, `hasConflict`, `approve`, `assignDriver`, `setStatus`, `upcoming`, `pendingCount` |
| `TripLog.php` | `trip_logs` | `forBooking`, `create` |
| `Maintenance.php` | `maintenance_schedules` + `_records` | `allSchedules`, `createSchedule`, `markCompleted`, `dueCount`, `dueList`, `refreshStatuses` |
| `Notification.php` | `notifications` | `send`, `forUser`, `markAllRead` |
| `Device.php` | `devices` | `findByMac`, `touch`, `all` |
| `GpsLog.php` | `gps_logs` | `insertBatch`, `latestPerDevice`, `todayCount` |

### `app/Controllers/` - handles a request

| File | Routes | Role check |
|---|---|---|
| `HomeController.php` | `/`, `/about` | public |
| `AuthController.php` | `/login`, `/register`, `/logout` | public |
| `DashboardController.php` | `/dashboard` | logged-in; shows role-specific view |
| `VehicleController.php` | `/vehicles*` | Admin only |
| `DriverController.php` | `/drivers*` | Admin only |
| `BookingController.php` | `/bookings*` | mixed - Requester for own, Admin for all, Driver for assigned |
| `TripController.php` | `/trip_log`, `/assignments` | Driver |
| `MaintenanceController.php` | `/maintenance*` | Admin |
| `ReportController.php` | `/reports*` | Admin |
| `NotificationController.php` | `/notifications` | logged-in |
| `GpsController.php` | `/gps`, `/tracking`, `/devices`, `/api/positions` | `/gps` is public (for devices), rest is Admin |
| `ErrorController.php` | fallback 404 | public |

### `app/Views/` - the HTML

Mirrors controller names. `layouts/header.php` and `layouts/footer.php` wrap
every page (navbar, flash messages, footer).

### `sql/` - the database

| File | Purpose |
|---|---|
| `schema.sql` | Creates all 10 tables with keys, indexes, foreign keys, ENUMs. |
| `seed.sql` | Demo users, vehicles, bookings, maintenance schedules, GPS devices. |

---

## 5. Request flow (walk through this twice before viva)

**Scenario: a Requester submits a booking**

1. User fills the form at `/bookings/new` and clicks Submit.
2. Browser sends `POST /bookings/new` with form fields + a CSRF token.
3. `public/index.php` matches the URL -> calls `BookingController@create`.
4. Controller:
   - Calls `requireRole(['Requester','Administrator'])` - throws 403 if not.
   - Calls `csrfCheck()` - throws 400 if the token is missing/wrong.
   - Reads form inputs, validates (all fields present, end > start).
   - Calls `Booking::hasConflict(vehicleId, start, end)` - a SQL query that
     looks for any approved / in-progress booking overlapping the window.
     If true, show error.
   - Calls `Booking::create([...])` - inserts into `bookings` table.
   - Calls `Notification::send(...)` - rows for every admin.
   - `Flash::set('success', ...)` + `redirect('/bookings/42')`.
5. Browser follows redirect, controller for show() runs, view renders.

### The conflict check SQL (worth memorising)

```sql
SELECT COUNT(*) FROM bookings
WHERE vehicle_id = :vid
  AND status IN ('Approved','Driver Assigned','In Progress')
  AND NOT (end_dt <= :start OR start_dt >= :end)
```

The `NOT (end <= start OR start >= end)` is the classic
**interval-overlap** test. If there's any such row, the new booking is rejected.

### What to say if asked "how do you prevent two bookings at once?"

> "On every submission the controller calls `Booking::hasConflict()`,
> which is a SQL query against the `bookings` table filtered by
> `vehicle_id` and the booking window. It uses a composite index on
> `(vehicle_id, start_dt, end_dt)` so it stays fast. If any row overlaps
> the requested window the submission is rejected before INSERT."

---

## 6. Authentication - how login works

1. User posts email + password to `/login`.
2. `AuthController@login` calls `Auth::login($email, $pwd)`.
3. `Auth::login`:
   - Loads the user row by email.
   - Runs `password_verify($pwd, $row['password_hash'])`.
   - On success: `session_regenerate_id(true)` (prevents session fixation),
     stores `$_SESSION['user_id']`.
4. Every protected page calls `$this->requireLogin()` or
   `$this->requireRole(['Admin'])` at the top.

### Passwords are stored as **bcrypt hashes**, never plaintext

- Generated by `password_hash($pwd, PASSWORD_BCRYPT)` at registration.
- Verified by `password_verify($plain, $hashFromDb)`.
- Bcrypt is slow on purpose - makes brute-force expensive.

### What to say if asked "is it secure?"

> "Passwords are bcrypt hashes - we never store plaintext. CSRF tokens
> protect every POST. SQL uses PDO prepared statements so injection is
> impossible. Access control is enforced server-side on every request, not
> just in the UI."

---

## 7. The two CRUDs you have to demo

A CRUD is **Create, Read, Update, Delete**. You have two full ones plus
the booking workflow.

### CRUD #1 - Vehicles

| Action | URL | Controller method |
|---|---|---|
| Create | `/vehicles/new` | `VehicleController@create` |
| Read | `/vehicles` | `VehicleController@index` |
| Update | `/vehicles/{id}/edit` | `VehicleController@edit` |
| Delete | POST `/vehicles/{id}/delete` | `VehicleController@delete` |

Delete has a safety check: if the vehicle has booking history, it's
marked **Out of Service** instead of hard-deleted (keeps audit trail).

### CRUD #2 - Drivers

Same shape. Delete is also soft when trip history exists (sets
`availability = 'Inactive'`).

### What to say if asked "why isn't delete a real delete?"

> "An audit system should never lose history. A real delete would
> break the foreign keys from bookings and trip logs. So if the row has
> history, we flip a flag - the admin can still see it, but it is
> excluded from the dropdowns and reports."

---

## 8. Features to demo (demo order)

Follow this exact order tomorrow:

### Setup (do this BEFORE the viva starts)

1. On the Mac: `cd ~/Sites/sanda_msc && php -S localhost:8000 -t public public/router.php`.
2. Open two browser windows side by side (one for Admin, one for Requester/Driver).
3. Log out of both.

### Demo flow (6 minutes)

1. **Login as Admin** (`admin@vtbts.lk / admin123`)
   - Show the dashboard - KPIs, upcoming bookings, maintenance alerts.
2. **Vehicle CRUD** at `/vehicles`
   - Add a new vehicle (fake reg no like `TEST-001`).
   - Edit it (change the status to In Service).
   - Delete it (confirms the trash button works).
3. **Driver CRUD** at `/drivers`
   - Add a mobile number to an existing driver, click Save.
4. **Login as Requester** (`staff@vtbts.lk / staff123`) in the other window
   - Click "New Booking", fill the form.
   - Try to pick an overlapping window - server rejects it (this is
     your showpiece).
   - Submit a valid one - lands as Pending Approval.
5. **Switch back to Admin**
   - Dashboard shows the pending count went up.
   - Open the booking, Approve, then Assign a driver.
6. **Login as Driver** (`driver@vtbts.lk / driver123`)
   - "My Assignments" shows the new trip.
   - Click Start - trip becomes In Progress.
   - Click Log, submit odometer + fuel - trip Completed.
7. **Back to Admin**
   - Maintenance page - mark one as Done.
   - **Live Tracking** - open `/tracking`, show the map with device
     markers.
8. **Trigger a live GPS point from the Mac terminal:**
   ```bash
   curl -X POST http://localhost:8000/gps \
     -H "Content-Type: application/json" \
     -d '{"id":"009BFEC1","ts":'$(date +%s)',"data":[{"ts":'$(date +%s)',"la":6.829,"lo":79.968,"spd":45,"dir":90}]}'
   ```
   The map updates within 15 s.

---

## 9. The database (don't memorise all tables - memorise the 4 big ones)

### `users`
Everyone - Requester, Driver, Admin. Email is UNIQUE. Password is bcrypt.

### `vehicles`
`reg_no` is UNIQUE. `status` is an ENUM
(`Available / In Use / In Service / Out of Service`).

### `bookings`
The heart of the system. Columns to remember:
- `requester_id` -> `users.user_id`
- `vehicle_id` -> `vehicles.vehicle_id`
- `driver_id` -> `drivers.driver_id` (NULL until assigned)
- `start_dt`, `end_dt`
- `status` ENUM (Pending Approval / Approved / Driver Assigned / In Progress / Completed / Rejected / Cancelled)
- Composite index on `(vehicle_id, start_dt, end_dt)` - for the conflict query

### `gps_logs`
Append-only, high-volume. One row per GPS point. Indexed by `(device_id, gps_ts)`.

### What to say if asked "is this in 3NF?"

> "Yes. Every non-key column depends on the whole primary key, and there
> are no transitive dependencies. The ERD is in Portfolio Chapter 1
> section 3.4. For example, driver details live in `drivers`, personal
> details live in `users` - they're not duplicated."

---

## 10. Likely viva questions

| Question | Your answer in one breath |
|---|---|
| Why PHP and not Node / Python? | "The module recommended PHP, and it is well-suited to CRUD-heavy data apps. I wanted to show MVC fundamentals on the stated stack." |
| Why no framework (Laravel, Symfony)? | "I wanted to understand routing, autoloading, PDO and session handling myself. The core is about 150 lines." |
| How do you prevent SQL injection? | "Every query uses PDO prepared statements - parameters are bound separately, never concatenated into SQL." |
| How do you prevent CSRF? | "A random token in the session; every POST form carries it as a hidden field and the controller's `csrfCheck()` rejects mismatches with HTTP 400." |
| How are passwords stored? | "Bcrypt hashes - `password_hash` at registration, `password_verify` at login. No plaintext anywhere." |
| How do you detect booking conflicts? | "One SQL query filtered by vehicle_id, status IN (approved states), and the NOT (end <= start OR start >= end) interval-overlap test. Composite index keeps it fast." |
| What if 500 vehicles and 100 users? | "The NFR target. Composite indexes on bookings and gps_logs keep the hot queries O(log n). I'd add pagination and caching for larger scale." |
| What's the plan for the rest of the term? | "Weeks 9-10 harden workflows and build reports. 11-12 refactor and bug-fix. 13 assembles the portfolio. 14-15 viva prep." |
| How do you handle a driver's licence expiring mid-trip? | "`Driver::availableFor($start, $end)` filters by `license_expiry >= end_date`, so expired drivers never appear in the assignment dropdown." |
| What is the GPS endpoint? | "`POST /gps` accepts a JSON batch from an X2150 tracker; the controller validates lat/lon ranges, looks up the device by mac_id, and bulk-inserts into `gps_logs`. Admin map polls `/api/positions` every 15 seconds." |
| Can you add a driver in real time? | "Yes - admin's /drivers/new form creates a driver profile linked to a user account. Mobile number can be entered there too." |
| How do you test it? | "Manual testing via the use-case scenarios in Portfolio Chapter 1. Plan for automated tests in Week 10 as the proposal timeline says." |
| What's the biggest thing you learned? | "How much care server-side validation needs. The UI is a nicety - the real rules (conflict check, licence expiry, role access, append-only logs) have to live in PHP, not JavaScript." |

---

## 11. What is new this week

**Vehicle Delete, Driver Delete** - rounded out the two CRUDs.
**Driver form Mobile number** - admin can enter / edit it.
**Upcoming bookings query** - now matches active + pending, not only future.
**GPS tracker registered** (device `00851104`).

If asked "what did you just add?" that is your list.

---

## 12. If something breaks live

- "In the interest of time I'll show that on a slide" and move on.
- Do NOT debug in front of them.
- Do NOT apologise more than once.
- Have the slide deck open on a second desktop as a backup.

---

## 13. Final checklist for tomorrow morning

- [ ] Mac on charge, Wi-Fi off (so your offline setup is real).
- [ ] MySQL running: `brew services list` shows `started`.
- [ ] App running on port 8000 before you leave home.
- [ ] Browser windows arranged: Admin left, Requester/Driver right.
- [ ] One test booking already created so the dashboard isn't empty.
- [ ] Credentials file closed - don't share your screen with it open.
- [ ] Deep breath. You built this. You know it.

Good luck.
