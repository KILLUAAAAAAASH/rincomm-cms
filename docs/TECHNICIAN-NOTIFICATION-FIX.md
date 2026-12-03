# Technician assignment notification fix

The observer resolves the current technician foreign key instead of using a previously loaded relationship. In-app alerts are immediate; email/SMS are queued for the existing delivery worker. New lead assignments use the title Job assigned. Previous leads receive reassignment notices.

## Install
Preserve your existing .env, APP_KEY, storage and database. Install dependencies in the project directory, then run:

    php artisan optimize:clear
    php artisan notifications:sync-job-assignments

The repair command restores missing in-app notices for current assigned/in-progress jobs, including team members. It does not replay SMS or email. Repeating it does not add duplicate notices. Read notices are preserved.

For ongoing SMS/email delivery run the existing scheduler locally:

    php artisan schedule:work

This may send real queued messages and use SMS credits. Check the administrator Delivery Log for queued, invalid_recipient, failed, unknown, accepted or simulated outcomes. A log/array mailer does not deliver to an inbox. A provider acceptance is not handset receipt.

No schema changes are needed for this fix. Existing communications migrations must already be applied.

## Validation
636 tests, 3389 assertions passed, including assignment via the admin endpoint, cached null recipient, reassignment, notification inbox access and idempotent recovery. HTTP/email were mocked; no real SMS/email sent. Blade compilation passed. Cached-recipient failure was reproduced before the fix.
