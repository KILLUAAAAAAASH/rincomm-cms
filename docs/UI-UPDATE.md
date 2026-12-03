# Approved Rincomm interface update

## Design

The original teal Rincomm identity, sidebar, search and role navigation remain. Solid neutral surfaces, restrained teal accents, square panels and fields, and modest rounding on buttons establish a consistent hierarchy. No gradients are used in the application interface.

The desktop dashboard follows a Z-shaped reading order: page title at upper left, primary reporting action at upper right, a single row of four key indicators, then collections and action queues. Compact work lists complete the lower section. Customer and technician dashboards use the same hierarchy with role-specific data. Four indicators stay in a single row at narrow widths, using shorter number displays and wrapping labels. Detailed tables and reports can still require scrolling.

The login page includes a faded electricity tower and power lines, a solid teal-tinted identity panel, and the existing customer/employee forms. Existing authentication endpoints and field names remain intact.

## Navigation and notifications

Only the selected submenu receives a filled highlight. Shared controller destinations distinguish their query parameters, including relocation/transfer, coverage areas, reports/analytics, payment sections and advisory types. The relevant sidebar group opens automatically. Contextual navigation contains links for the current module instead of an unrelated global link row.

A header bell displays the authenticated user's unread in-app count (up to 99+). Its preview contains message titles and times. It refreshes every 30 seconds while the page is visible. Opening the preview does not mark messages read. The explicit mark-all-read action affects only the user's own in-app notifications. SMS/email delivery status remains in the delivery log, separate from the in-app unread count.

## Financial visuals

Collection bars use completed payments and actual payment dates. Outstanding balances exclude draft/cancelled invoices and subtract completed payments. The reports page includes monthly billed/collected values, ticket and job status distributions, subscriber status and payment method breakdowns. Empty states explicitly show missing records rather than generated sample figures. The monthly trend covers up to the last 12 months inside the selected range; report totals cover the entire selected range.

## Installation over an existing system

Back up the application and database first. Update the application files while preserving the existing `.env`, database, `storage` contents, and uploaded files. The archive excludes private configuration, databases, dependencies and uploaded customer data. It includes production frontend assets, so an npm build is not required just to run this release. Use `composer install` if dependencies have not been installed.

Run commands from the directory containing `artisan`:

```powershell
php artisan optimize:clear
php artisan serve
```

There are no new migrations specifically for this interface update. Older installations that have not applied the prior functional release should follow DEPLOYMENT.md. Never use `migrate:fresh` on an existing database.

## Verification limits

630 automated tests passed (3346 assertions), including navigation selection, notification ownership, financial aggregations, customer/technician rendering and existing application behavior. Production assets built successfully. Desktop visual inspection used actual Laravel-rendered demo pages in a static browser preview; it did not exercise live backend requests. Live payment acceptance, SMS/email delivery, RouterOS access and unattended hosting/scheduler operation require checks against the configured staging/production services. This release does not constitute a public deployment or prove those integrations are live.
