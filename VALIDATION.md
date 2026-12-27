# First Laravel backend validation

This file records the implemented local milestone. Hosting, DNS and production email have not been configured.

## Automated backend verification

- Laravel 13.49.0, PHP 8.4.29 and MySQL Community Server 8.4.13.1.
- 32 passing PHPUnit tests with 160 assertions against a dedicated MySQL test database.
- Coverage includes registration, password hashes and verification, login/logout and throttling, reset tokens, password changes, profile mass-assignment protection, verified-only posting, uploads, annual housing prices, inactive categories, public visibility, database search/pagination, private photos, ownership, edit/resubmit, staff restrictions, moderation state transitions, account suspension, saved-post isolation, escaped admin content, and controlled staff-role changes.
- Regression coverage confirms a maximum-only price filter works and an inverted price range is rejected.
- The test-database guard runs before refresh/migration and refuses a database that is neither named with `_test` nor in-memory SQLite.

## Real HTTP and browser verification

- 38 checks through the running Laravel server: session bootstrap, missing-CSRF rejection, login/logout, member rejection at `/admin`, multipart `_method=PUT` editing, price persistence, returning edited posts to pending, private pending-photo rejection for another visitor, close-state constraints, price validation, private-path rejection, taxonomy order, and successful HTTP responses for all 18 HTML pages.
- In-browser: member login -> photo upload -> submit -> pending status in My account -> owner login -> admin queue -> approve -> published listing on the existing homepage -> listing detail -> save -> saved-post page -> keyword/location search.
- Desktop admin, account and homepage inspected. Admin and existing homepage also inspected at a 390 × 844 mobile viewport, without horizontal page overflow.
- No JavaScript console errors were reported in the inspected browser journey.
- Disposable browser fixture accounts, offers and their photos are removed after verification. They are not shipped as default users or catalogue inventory.

## Source and deployment checks

- Frontend JavaScript syntax and 123 local asset/page references pass `node scripts/check-frontend.cjs`.
- No HTML page loads the old sample-data script. Comparison can remain local; accounts, listings and saved posts use the server.
- Composer manifest validates; dependency audit reports no published advisories at the time of this check. Recheck advisories during maintenance.
- Laravel Pint formats the PHP source. The GitHub workflow runs MySQL-backed tests and source checks; it does not deploy.
- `php artisan kopa:check` passes for the local MySQL installation. Production preflight is intentionally not satisfied by local debug/log-mail settings.
- Only `public/` is intended as the web document root. `.env`, test credentials, the local runtime map, logs, cached views, uploaded photos and database files are excluded from Git.

## Remaining work before public launch

Confirm the hosting plan and PHP extensions, configure the domain/HTTPS and transactional email, create the real owner account, set real support/privacy/retention details, establish database-plus-photo backups and test restoration, and run acceptance/load checks on the purchased host. Buyer–seller messaging, reports, payments and identity/agent checks are future milestones.
