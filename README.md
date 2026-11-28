# Unified Emergency Ambulance System (UEAS)

A full-stack Laravel 12 emergency ambulance coordination, live fleet tracking, and dispatch management platform built for patients, ambulance drivers, dispatchers, operators, and administrators across Bangladesh.

> **Emergency Notice:** UEAS is a coordination and demonstration platform. If someone is in immediate danger, contact your local emergency services directly. Do not use this application as a replacement for official emergency dispatch services.

---

## Key Features

### 1. 1-Tap Emergency SOS & Auto-Dispatch Cascade
- Citizens and guests can trigger **1-Tap Emergency SOS** (`/emergency-requests/auto-dispatch`) with pickup GPS coordinates and emergency nature.
- `AutoDispatchService` ranks the nearest active, available, verified ambulances using the Haversine distance formula.
- Candidates receive a **25-second response window** with real-time siren alerts on the driver dashboard; if declined or timed out, the system automatically cascades to the next nearest driver.

### 2. Live Fleet Map & Ambulance Marketplace
- **Public Live Map (`/live-map`):** Guests and patients can inspect available ambulances across Bangladesh in real time, locate themselves via GPS, and send a direct booking request (`/marketplace/ambulances/{ambulance}/request`).
- **Marketplace Search (`/marketplace`):** Supports **10 ambulance types** (`Basic Life Support (BLS)`, `Advanced Life Support (ALS)`, `ICU Ambulance`, `AC Ambulance`, `Freezer Ambulance`, `Air Ambulance`, `Neonatal Ambulance`, `Cardiac Ambulance`, `Hearse / Dead Body Ambulance`, and `Boat Ambulance`).
- Search results prioritize ambulances with fresh live locations (updated within 60 seconds) ordered by straight-line distance from pickup, falling back to primary upazila, same district, and nearest other districts. If the requested type is unavailable, alternative available types are listed in the same priority order.

### 3. Single Active Trip Lock & Driver Active Trip HUD
- Transactional database row locking (`lockForUpdate()`) prevents drivers and ambulances from accepting or being assigned to multiple concurrent active trips.
- Incoming request polling suppresses new alerts while a driver is on an active trip.
- **Active Trip HUD:** Displays patient pickup/destination details, one-tap **Call Patient**, and **Google Maps Turn-by-Turn Navigation**.

### 4. Patient Trip Confirmation & Admin Cancellation Resolution
- **Patient-Only Completion:** Drivers cannot self-complete an active booking to release their ambulance (`403 Forbidden`). Only the **patient** can press **Confirm Trip Completed** (on `/bookings/{booking}`, `/citizen/dashboard`, or `/emergency-requests/{emergencyRequest}`), which marks the trip `completed`, sets the ambulance back to `available`, and notifies the driver.
- **Driver Cancellation Requests:** If an issue prevents completion or the patient cannot confirm, the driver can submit a **Cancellation Request** with a written reason directly from the active trip card.
- **Admin Review Panel (`/admin/cancellation-requests`):** Administrators are notified immediately and can click any request to inspect **patient phone number**, **driver phone number**, **full trip details**, and the **driver's reason**, then **Accept** (cancels the trip, releases the ambulance as `available`, and notifies both parties) or **Reject** (keeps the trip active and notifies the driver).

### 5. Public Shareable Live Trip Tracking & Mobile Bottom Sheet
- Bookings and emergency requests automatically generate a unique UUID `share_token`.
- Anyone with the tracking link (`/track/{share_token}`) can monitor live ambulance location, pickup/destination route, and ETA without logging in, with a one-tap **Share via WhatsApp** option.
- Responsive mobile sliding bottom-sheet drawer shows live ETA, emergency PIN, driver info, and call controls.

### 6. Driver Onboarding, Verification & Direct Fleet Management
- **Driver Application (`/driver/apply`):** Applicants submit license, NID, ambulance photos, vehicle type, and primary service district/upazila for admin review.
- **Admin Direct Fleet Creation:** Administrators can register ambulances and driver accounts directly (`/admin/ambulances`), issuing temporary credentials with a mandatory initial password change prompt.
- **Document Verification Lock:** Drivers can update contact info and primary service area immediately, while document/vehicle edits require admin approval before restoring availability.

### 7. Dispatcher & Operator CAD Workflow
- Dispatchers manage the request queue (`/dispatch/emergency-requests`), assign or reassign available ambulances and operators, and review status history.
- Operators advance assigned trips through validated status transitions:
  ```text
  assigned → accepted → en_route → arrived → transporting → completed
  ```
- Operators can explicitly share live trip coordinates during active trips.

### 8. Bilingual UI (English / বাংলা) & Dark/Light Theme
- Built-in language switcher (`/language/en` and `/language/bn`) with bilingual Blade UI strings (`lang/bn.json`, `lang/en.json`).
- Persistent Dark/Light theme toggle across guest, authenticated, and public tracking pages.

---

## Tech Stack

- **Backend:** PHP 8.2+, Laravel 12
- **Database:** MySQL or SQLite
- **Frontend:** Blade templates, custom responsive CSS (`public/css/app.css`), vanilla JavaScript (`public/js/app.js`), Vite 7 + Tailwind CSS v4
- **Maps & Geolocation:** Leaflet + OpenStreetMap tiles, OpenStreetMap Nominatim (cached & throttled), Bangladesh GeoCode dataset (`public/data/`)
- **Testing:** PHPUnit 11 (`158` passing tests, `1200` assertions)
- **Deployment:** Vercel serverless configuration (`vercel.json`, `api/index.php`)

---

## Roles & Workspaces

| Role | Main Workspace | Key Capabilities |
| --- | --- | --- |
| **Administrator** | `/admin/dashboard` | Manage hospitals, fleet, driver applications, profile updates, trip cancellation requests, dispatch queue, and analytics reports |
| **Dispatcher** | `/dispatch/dashboard` | Filter emergency requests, assign/reassign ambulances and operators, monitor active trips |
| **Operator** | `/operator/dashboard` | Advance assigned emergency trip stages and share live trip location |
| **Driver** | `/driver/dashboard` | Toggle live GPS availability, respond to SOS/booking requests, navigate trips, submit cancellation requests to admin |
| **Patient / Citizen** | `/citizen/dashboard` | Trigger 1-Tap SOS, search & book ambulances, share live tracking links, confirm trip completion |
| **Hospital Staff** | `/hospital/dashboard` | Access hospital portal workspace |

> Patients register at `/register` (`/register/patient`). Driver accounts are provisioned through `/driver/apply` or directly by an administrator.

---

## Local Setup

### Prerequisites
- PHP 8.2 or higher + Composer
- Node.js & npm
- MySQL or SQLite

### Installation

```bash
git clone https://github.com/bappy-81/Unified_Ambulance_System.git
cd Unified_Ambulance_System
composer install
```

Create your `.env` file and generate the application key:

```bash
cp .env.example .env
php artisan key:generate
```

*(On Windows PowerShell, use `Copy-Item .env.example .env` instead of `cp`.)*

Configure your database in `.env` (MySQL or SQLite), then run migrations and build frontend assets:

```bash
php artisan migrate
npm install
npm run build
```

Start the local development server:

```bash
php artisan serve
```

Visit `http://127.0.0.1:8000`.

### Local Demo Data (Optional)

The default `php artisan db:seed` command does **not** create login accounts. For local testing only (`local` or `testing` environments):

1. Set a unique password (minimum 16 characters) in `.env`:
   ```dotenv
   DEMO_ACCOUNTS_PASSWORD=use-a-unique-local-demo-password
   ```
2. Run the demo seeders:
   ```bash
   php artisan db:seed --class=DemoAccountsSeeder
   php artisan db:seed --class=DemoDriverSeeder
   ```

---

## Running Tests

```bash
php artisan test
```

The test suite covers authentication and role access, emergency requests, 1-Tap SOS auto-dispatch cascade, marketplace search & privacy, single active trip locking, patient trip confirmation, driver-to-admin cancellation requests, live map polling, shareable tracking links, localization, theme mode, and reporting.

---

## Maps, Privacy & Security Notes

- **Contact Privacy:** Driver phone numbers are hidden from search results, and patient contact numbers are hidden from drivers until a booking is accepted.
- **Location Privacy:** Marketplace area distance estimation sends only the selected upazila and district names to Nominatim (cached for 30 days and throttled to max 1 request/second). Live driver location sharing requires explicit availability and expires after 60 seconds without updates.
- **Server-Side Enforcement:** All role permissions, trip ownership checks, status transitions, and cancellation approvals are validated server-side inside database transactions.
- **Production Checklist:** Keep `.env` untracked, set `APP_DEBUG=false`, configure HTTPS (required for browser GPS on non-localhost origins), and set an identifiable `NOMINATIM_USER_AGENT`.

---

## Project Structure

```text
api/                    Vercel serverless PHP entrypoint
app/
  Enums/                AmbulanceType enum (10 types)
  Http/Controllers/     Auth, Marketplace, DriverPortal, Dispatch, Admin & Cancellation controllers
  Models/               User, Ambulance, AmbulanceBooking, EmergencyRequest, TripCancellationRequest, etc.
  Notifications/        In-app database notifications
  Services/             AutoDispatchService, BangladeshGeography, LocationGeocoder, Notifiers
database/
  migrations/           Database schema migrations
  seeders/              Default and local-only demo seeders
lang/                   English & Bangla localization files
public/                 Built Vite assets, CSS/JS, and Bangladesh GeoCode data
resources/views/        Blade templates for all roles and public pages
routes/web.php          Role-protected and public web routes
tests/                  Unit and Feature tests
vercel.json             Vercel deployment configuration
```
