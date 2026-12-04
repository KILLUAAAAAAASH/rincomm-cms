# Rincomm deployment and recovery

This release extends the uploaded Laravel application. It needs PHP 8.2 or newer, Composer, MySQL, HTTPS and a server scheduler. The compiled frontend is included. Run `npm ci && npm run build` after changing frontend source; Node is a build dependency, not the application server.

## Existing installation

1. Back up the database and private uploaded files. Preserve the existing `.env` and `APP_KEY`. An application key change makes existing encrypted backups unreadable.
2. Enter maintenance mode with `php artisan down`. Pause queue workers and the scheduler during deployment.
3. Copy the updated source. The supplied ZIP excludes credentials, Git history, dependencies, local databases and private uploads. Do not replace your existing storage directory with an empty copy.
4. Run `composer install --no-dev --prefer-dist --optimize-autoloader` using the included lock file.
5. Run `php artisan migrate --force`. Run `php artisan coverage:backfill` to classify existing subscribers from approved applications or completed relocations. Review unassigned subscribers manually; the command does not guess areas from free-form addresses.
6. Run `php artisan optimize:clear`, then `php artisan config:cache` and `php artisan view:cache`. Run `php artisan storage:link` if the public storage link is missing. Grant the application write access to `storage` and `bootstrap/cache`.
7. Point the web server document root at `public`, set `APP_ENV=production`, `APP_DEBUG=false`, the HTTPS `APP_URL`, secure cookies, and the appropriate database, mail and existing IPROG settings. Keep private uploads outside public storage.
8. Restore the scheduler, restart queue workers and run `php artisan up`. Do not run the demo seeder in production.

## Scheduler

Configure a server cron job every minute, using the real PHP executable and application directory:

```
* * * * * cd /path/to/rincomm-cms && php artisan schedule:run >> /dev/null 2>&1
```

Existing recurring invoice, invoice lifecycle, scheduled plan-change and disconnection-notice commands remain scheduled. New commands queue billing reminders and deliver queued account notifications. `php artisan schedule:list` shows the configured times and application timezone.

For new invoices, payment is due two days after billing. The first reminder is due on billing day. A missed advance reminder can be queued one day before payment is due. Billing jobs run hourly during the operating window (07:00–23:59, Asia/Manila); dispatch runs every minute. The overdue notice is due two days after payment is due. Its stated disconnection date is two days after the notice is triggered. Staff can review eligible accounts in Billing → Due for disconnection review. Each milestone is sent once per invoice and due-date value. Disconnection alerts use the existing configured notice date and require an outstanding overdue balance. They do not disconnect the subscriber's router.

## Notification operations

The implementation reuses `IprogSmsService::sendNotificationMessage`. It does not replace OTP delivery. Transactional messages are recorded in a persistent outbox. Email/SMS sending occurs through `notifications:deliver`, rather than during the business transaction. Staff can inspect the delivery log; only administrators can retry a failed or uncertain message after reviewing provider records.

`accepted` means the SMS provider or mail transport accepted the request, not that a handset received it. There is no new provider delivery-receipt webhook in this release. Transport timeouts are marked `unknown`; the application never silently retries them because the provider may already have accepted the request. Missing configuration is `failed`, invalid addresses are `invalid_recipient`, and log/array email transports are `simulated`. Billing messages are suppressed when the invoice is no longer payable before sending. Existing ticket and plan-change decision email paths are retained to avoid sending duplicate emails; those legacy email calls are not part of the new delivery log.

The scheduler will send real messages when production credentials are configured. First test with designated test recipients. Neither the automated tests nor this development session sends real SMS messages.

## Advisory audiences

Draft an advisory, review the selected coverage areas, then publish. Selecting no areas means all subscribers. Area notices use each subscriber's explicitly assigned coverage area. A subscriber without an area receives global advisories only. Future maintenance banners appear before the start time and show the schedule; other banners appear during their configured active interval. Resolving an advisory queues a resolution notice for the current audience.

## Backup and restore

The administrator settings page can download an encrypted database backup after password confirmation. `php artisan database:archive backup` creates the same encrypted archive in private local storage.

Database archives exclude cache, queued jobs, sessions and password-reset tokens. Uploaded documents, payment proof files, job photographs and the application key require a separate secure filesystem backup. Keep backups off the application server as well as locally.

For restoration, pause workers and scheduling, enter maintenance mode, and run:

```
php artisan down
php artisan database:archive restore --file=/absolute/path/backup.enc --confirm-restore
php artisan optimize:clear
php artisan up
```

The restore verifies encryption, database driver, table/column schema and foreign-key references. It creates a pre-restore backup, replaces the database contents transactionally, clears sessions and queued jobs, and suppresses restored unsent notifications so old SMS messages cannot be replayed. The CLI restore accepts archives up to 100 MB. Larger installations should use tested native database tooling and filesystem snapshots. Do not run restore with live workers or ongoing writes.

## Release validation and remaining checks

Automated tests run on PHP 8.3 with SQLite, including the original regression suite and added operational tests. The Vite production build and Blade compilation pass. All four new migrations were rolled back and reapplied successfully in an isolated database.

A live MySQL server, actual SMS/mail delivery, payment gateway, MikroTik router and browser viewport checks have not been exercised in this environment. The managed preview could not launch the PHP runtime. Validate those integrations and phone/tablet/desktop layouts in a staging installation before production use. No public deployment has been created; PHP-capable hosting and its deployment access are still required.

## Running while an operator laptop is off

Run the application, current billing database and scheduler on an always-on host. A cron job on the laptop stops when the laptop shuts down. Configure the production timezone as Asia/Manila, use a real mail transport, and set IPROG credentials in the host's secret configuration. Run `php artisan notifications:check-setup` there. It reads configuration without sending a message. Verify the cron invocation in the host logs. First use a staging database and controlled recipients to verify invoice generation, channel acceptance, receipt on the phone and receipt in the mailbox. Do not use real customer addresses for the initial test.

The equipment migration checks existing active IPs before adding the uniqueness constraint. Resolve flagged assignments with the inventory owner and rerun the migration. Released assignments retain their historical IP. Maintenance mode and pausing schedulers keep assignment changes out of this migration.

An explicit SMS rate-limit rejection is retried with a delay up to three times. An interrupted or ambiguous send needs provider-log review. Staff can view delivery status; administrators can retry an individual reviewed channel. Personal inbox deletion affects only that recipient's in-app copy.
