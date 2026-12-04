# Rincomm Internet Service Management System

Laravel 12, Blade, Tailwind, Vite and MySQL application for ISP subscriber management, billing, payments, support, technician dispatch and administration.

This release extends the provided source through FRS Modules 10–14, integrates operational notifications with the existing SMS provider and preserves Modules 1–9.

- [Deployment, scheduler and recovery](docs/DEPLOYMENT.md)
- [Fourteen-module requirements coverage and verification limits](docs/FRS-COVERAGE.md)
- [Notification event map](docs/NOTIFICATIONS.md)

## Local development

Use PHP 8.2+, Composer and MySQL (or SQLite for isolated testing). Preserve your existing `.env` when updating. A new local installation can copy `.env.example`, run `composer install`, `php artisan key:generate`, `php artisan migrate`, `npm ci`, and `npm run build`. The original frontend development command is `npm run dev`; run the Laravel server separately with `php artisan serve`.

Use `php artisan db:seed` only for isolated demo data outside production. The demo accounts use `password` and must never be exposed as production accounts. Use `php artisan test` to run the automated suite. The new outbox is processed by `php artisan notifications:deliver`; see the deployment guide before enabling real delivery.

## December billing and inventory release

See [deployment and scheduler setup](docs/DEPLOYMENT.md) and [verification results](docs/RELEASE-VERIFICATION.md). Use a staging database for the first migration and provider test.
