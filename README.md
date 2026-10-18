<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## UEAS authentication and roles

Run `php artisan migrate` to add the `role` column to users. Public patient registration does not allow users to choose privileged roles; driver accounts require administrator approval. Passwords are hashed by Laravel, and login uses session authentication.

Available roles are `admin`, `dispatcher`, `operator`, `driver`, `hospital_staff`, `patient`, and the legacy `citizen` role. Admins can sign in at `/admin/login`. Their protected workspaces are `/admin/dashboard`, `/dispatch/dashboard`, `/operator/dashboard`, `/driver/dashboard`, `/hospital/dashboard`, and `/citizen/dashboard`.

To promote a user to administrator, use Laravel Tinker from a trusted local environment:

```php
$user = App\Models\User::where('email', 'admin@example.com')->firstOrFail();
$user->role = 'admin';
$user->save();
```

## Hospital and ambulance management

Admins can manage hospitals and ambulances from the admin dashboard or directly at `/admin/hospitals` and `/admin/ambulances`. Hospital and ambulance records can be edited or deactivated; ambulance records are not hard-deleted, preserving their identifiers and hospital association for historical references. Vehicle numbers are unique, and ambulance coordinates and statuses are validated.

## Emergency requests

Authenticated patients (and legacy citizen accounts) can submit and track their own requests at `/emergency-requests`. Requests are created with `pending` status, and only the submitting user can view their request history. Admins and dispatchers can review the request queue at `/dispatch/emergency-requests`. Optional destination hospitals must be active.

## Patient and ambulance driver accounts

Patient accounts register immediately with their name, email, and mobile number at `/register`. Drivers apply at `/driver/apply` with their contact, ambulance, and five verification images. Uploaded documents are stored on the private local disk; only admins can review them at `/admin/driver-applications`. Approval creates the driver account and ambulance; pending or rejected applicants cannot log in as drivers.

Verified drivers set their availability and current coordinates at `/driver/dashboard`. Patients search `/marketplace` by pickup coordinates; every available verified ambulance is listed nearest first. A booking starts as `pending`, and the driver accepts or rejects it from `/driver/bookings`. Acceptance reserves the ambulance; patient cancellation releases it. No payment processing is included.

For local marketplace testing, run `php artisan db:seed --class=DemoDriverSeeder` to add ten clearly labelled demo drivers and available ambulances around BAUST in Saidpur. The seeder is safe to rerun and uses reserved `.test` email addresses and placeholder phone numbers; these are not real drivers or contact details.

Patients and verified drivers can view and edit their name, email, mobile number, and address from **My profile** in their dashboard. Driver replacement documents and ambulance registration details are submitted as an admin-reviewed request; existing verified information remains in use until approval. Admins review these at `/admin/driver-profile-updates`.
