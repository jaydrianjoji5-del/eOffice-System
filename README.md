# ICT E-Office Memo & Letter Management

A role-based Laravel application for memo and letter upload/review, authorized-document task assignment, staff task tracking, activity auditing, and printable reports.

## Stack

- Laravel 13 and PHP 8.3
- MySQL through Laragon
- Blade with Bootstrap 5.3 via CDN
- Browser print styles for Admin reports

This project currently uses Laravel 13 as declared by `composer.json`; it is not a Laravel 11 installation.

## Run locally with Laragon

1. Start **MySQL** in Laragon.
2. Create a MySQL database named `eoffice` (for example, in HeidiSQL).
3. Ensure PHP has `openssl`, `mbstring`, `fileinfo`, and `pdo_mysql` enabled. Tests also require `pdo_sqlite`.
4. From this project directory, run:

   ```powershell
   php artisan migrate:fresh --seed
   ```

   `migrate:fresh` drops existing database tables before recreating and seeding them.
5. Start Laravel's local development server:

   ```powershell
   C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe artisan serve
   ```

6. Open <http://127.0.0.1:8000>.

The local `.env` uses the Laragon defaults (`root` with an empty password), MySQL database `eoffice`, file-based sessions/cache, and the synchronous queue. Adjust these values if your MySQL credentials differ. Do not use the sample credentials outside local development.

## HTTPS tunnels

Start the application locally, then point ngrok at its listening port (for example, `ngrok http 8000`). Open the ngrok HTTPS URL on each device. Keep `SESSION_DOMAIN=null` and leave `SESSION_SECURE_COOKIE` unset or `null` so cookies are host-only and automatically secure on HTTPS; clear cached configuration after changing environment values.

The application trusts forwarded headers from **all** proxies to support ngrok. Keep the application server private behind a trusted proxy, or restrict trusted proxies to known addresses before exposing it directly; otherwise clients can forge forwarded headers. Use `APP_DEBUG=false` and change the sample account passwords before making the application reachable through a tunnel. If using the Vite development server, its separate hot-reload endpoint must also be reachable over HTTPS; the existing Blade views use HTTPS CDN assets.

## Seeded accounts

| Email | Password | Role |
|---|---|---|
| `admin@ict.local` | `password` | Admin |
| `staff1@ict.local` | `password` | Staff |
| `staff2@ict.local` | `password` | Staff |

Change these development passwords before using the application with real or sensitive documents.

## Checks

```powershell
php artisan route:list
php artisan test
```

Documents are stored on Laravel's private local disk and downloaded through an authenticated route. Admin task assignments only accept authorized documents; staff can create and progress their own tasks, and Admins verify completed tasks.
