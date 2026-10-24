# Unified Emergency Ambulance System-UEAS

A web-based ambulance coordination platform for submitting emergency requests, managing ambulance availability, assigning operators, and following trip progress.

> **Emergency notice:** UEAS is a coordination and demonstration platform. If someone is in immediate danger, contact your local emergency services directly. Do not use this application as a replacement for emergency dispatch services.

## Highlights

- **Emergency requests:** Patients can submit and track requests, provide a pickup address, and optionally select map coordinates.
- **Live Ambulance Fleet Map & Trip Tracking:** Real-time interactive fleet tracking across Bangladesh with live pulsing markers for available and active trip ambulances, quick search, district/type filters, user GPS geolocation ("Locate Me"), and real-time pickup/dropoff/ambulance route tracking for patient and driver bookings.
- **Ambulance marketplace:** Patients choose one of ten ambulance types, pickup and destination district/upazila, and local addresses. Search results show first, with the map hidden until requested and a collapsed option to modify the search. Ambulances with fresh live locations appear first, ordered by straight-line distance from pickup; when live tracking is unavailable or stale, results fall back to pickup upazila, the rest of that district, then other districts. If no ambulance matches the selected type, the marketplace clearly says so and shows other available types using the same order. Drivers choose their ambulance type and primary district/upazila when applying. The map shows live driver locations only after the patient opens that driver's live-location control.
- **Booking privacy and updates:** Driver phone numbers are hidden from search results, and patient contact numbers are hidden from drivers until a booking is accepted. A new booking notifies its driver; acceptance or rejection notifies the patient through in-app database notifications, with the unread badge and notification message refreshed while they use the app.
- **Driver profile verification:** Drivers can immediately update their name, email, phone number, and primary service district/upazila. Changes to verified ambulance details or identity/vehicle documents require admin approval; the ambulance is unavailable while the request is pending, and the driver is notified when it is approved or rejected.
- **Admin operations dashboard:** Admins can see pending dispatch and driver-verification work, active trip stages and assignments, ambulance fleet status, stale driver locations, and a seven-day request trend from one dashboard.
- **Dispatch and assignment:** Dispatchers review the request queue, assign or reassign available ambulances and operators, and review assignment history.
- **Trip workflow:** Operators manage only their own assigned trips and advance requests through validated status transitions.
- **Location sharing:** Operators can explicitly share their location during an active trip. Authorized dispatchers and the request owner can see updates; location refresh uses periodic polling, not real-time streaming.
- **Hospital and vehicle administration:** Administrators manage hospitals, ambulances, driver applications, and driver verification updates.
- **Role-specific workspaces:** Dashboards and links are tailored for administrators, dispatchers, operators, drivers, hospital staff, and patients.
- **Reports and notifications:** Admin reports aggregate request activity; database notifications keep relevant users informed of emergency request changes.
- **Responsive interface:** Shared navigation, feedback messages, and responsive layouts support desktop and mobile screens.

## Technology

- PHP 8.2+
- Laravel 12
- MySQL or SQLite
- Blade templates, CSS, and browser JavaScript
- Leaflet with OpenStreetMap tiles for maps
- Vite and npm for the configured frontend asset build

## Getting started

### Requirements

- PHP 8.2 or later and Composer
- Node.js and npm
- A supported Laravel database, such as MySQL or SQLite

### Install

From the project directory:

```bash
composer install
```

Create your local environment file and application key:

```bash
cp .env.example .env
php artisan key:generate
```

On Windows PowerShell, use:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Configure the database in `.env` before migrating. For MySQL, set `DB_CONNECTION=mysql`, the database name, host, port, username, and password. For SQLite, set `DB_CONNECTION=sqlite` and configure `DB_DATABASE` to point to a writable SQLite database file.

Run migrations and install/build frontend dependencies:

```bash
php artisan migrate
npm install
npm run build
```

Start the local Laravel server:

```bash
php artisan serve
```

Open the URL printed by Artisan, usually `http://127.0.0.1:8000`.

During frontend development, `npm run dev` starts Vite. The application also serves its shared UI stylesheet and JavaScript from `public/css/app.css` and `public/js/app.js`.

## Roles and workspaces

| Role | Main workspace | Responsibilities |
| --- | --- | --- |
| Administrator | `/admin/dashboard` | Manage hospitals, ambulances, driver applications, reports, and dispatch operations |
| Dispatcher | `/dispatch/dashboard` | Filter the request queue, inspect requests, and assign ambulances and operators |
| Operator | `/operator/dashboard` | View assigned trips, update trip status, and share location during an active trip |
| Driver | `/driver/dashboard` | Manage availability, bookings, and profile verification requests |
| Hospital staff | `/hospital/dashboard` | Access the hospital workspace |
| Patient | `/citizen/dashboard` | Submit and track personal emergency requests, find ambulances, and manage bookings |

Patients can register at `/register`. Driver accounts are created only after an administrator reviews and approves an application submitted at `/driver/apply`. Administrative access is not available through public registration.

## Emergency dispatch workflow

The dispatcher assigns an active, available ambulance and an operator to an eligible request. The assignment and request updates are transactional and recorded in history. Operators can advance an assigned trip through:

```text
assigned → accepted → en_route → arrived → transporting → completed
```

The server validates each transition and verifies that the operator owns the assignment. Completing or cancelling an assignment releases the ambulance. Dispatchers can review the queue at `/dispatch/emergency-requests`.

## Maps and location privacy

Emergency requests can use a typed address, a selected point on the map, or browser geolocation. Marketplace searches require a contact number, a Bangladesh district, its matching upazila, and local pickup and destination details. Ambulance matching uses the selected district/upazila and the driver's registered primary service area; local pickup/destination details are kept for the driver to identify the exact place and are not used to find or rank ambulances. OpenStreetMap Nominatim receives only the selected upazila and district names to estimate area coordinates; the contact number and local addresses are not sent. Search results prioritize the pickup upazila, then other upazilas in that district, then other districts by approximate straight-line distance from the selected upazila—not road travel time.

The Nominatim public service receives only selected upazila/district names for marketplace area-level distance estimates. Results are cached for 30 days and uncached requests are throttled to no more than one per second. Configure an identifiable `NOMINATIM_USER_AGENT` for production and follow the [Nominatim usage policy](https://operations.osmfoundation.org/policies/nominatim/).

An operator must explicitly start location sharing during an active trip. Updates are authenticated, ownership-checked, and rate-limited. The request owner and dispatchers can access the latest location for the relevant assignment; this is periodic polling, not real-time tracking.

A driver must grant browser location permission and provide an initial GPS fix before becoming available. Browser geolocation requires HTTPS, except on localhost. The dashboard pulses the availability badge green when available and red when unavailable. While available, the driver's browser requests a screen wake lock where supported and refreshes the driver's location when the page becomes visible again; mobile browsers may still suspend location updates in the background or after the browser is closed. Patients can view a fresh position only by opening the search map for an ambulance returned by that search. Disabling availability clears the stored coordinates and stops sharing; location access also expires if updates stop for more than 60 seconds. Driver tracking uses periodic polling, not real-time streaming.

Maps use Leaflet and the OpenStreetMap public tile service with attribution. Follow the [OpenStreetMap tile usage policy](https://operations.osmfoundation.org/policies/tiles/); do not bulk-download or prefetch tiles. The Bangladesh district/upazila reference list is derived from [Bangladesh GeoCode](https://github.com/nuhil/bangladesh-geocode) and distributed under its MIT license; see `public/data/LICENSE.txt`.

## Local demo data

The default command `php artisan db:seed` does **not** create a login account. Never use real patient information in test or demo environments.

To create synthetic accounts for local testing:

1. Set a unique password of at least 16 characters in the untracked `.env` file:

   ```dotenv
   DEMO_ACCOUNTS_PASSWORD=use-a-unique-local-demo-password
   ```

2. Run the seeder:

   ```bash
   php artisan db:seed --class=DemoAccountsSeeder
   ```

This creates reserved `.test` email accounts for an administrator, dispatcher, operator, hospital staff, and two patients. All six accounts use the configured demo-only password. The seeder only runs in `local` or `testing`; do not configure this password or run demo seeders in production.

For marketplace-only local testing, `php artisan db:seed --class=DemoDriverSeeder` creates clearly labelled synthetic drivers and ambulances around BAUST in Saidpur. It is also restricted to `local` and `testing`.

## Tests

The PHPUnit feature suite covers authentication and role access, request ownership, dispatch assignment and status transitions, location validation and privacy, notifications, dashboards, reporting, and demo seeder safeguards.

```bash
php artisan test
```

## Security and operational notes

- Protected routes enforce authentication and role access on the server; hiding a navigation link does not grant or revoke permissions.
- User-submitted content is validated and rendered with Blade escaping.
- Passwords are hashed, and role changes are not accepted from public registration or profile forms.
- Assignment, ownership, and status transition checks are enforced server-side.
- Keep `.env` out of version control. Use unique production secrets, set `APP_DEBUG=false`, and configure production storage, database backups, logging, and HTTPS before deployment.
- Database notifications are not SMS or email delivery. No payment processing is included.

## Project layout

```text
app/                    Controllers, middleware, models, and services
database/migrations/    Database schema
database/seeders/       Safe default and local demo seeders
public/css/             Shared application stylesheet
public/js/              Shared navigation and confirmation behavior
resources/views/        Blade pages and shared layouts
routes/web.php          Web routes and role-protected route groups
tests/Feature/          Authentication and workflow tests
```
