# Kopa — Laravel marketplace foundation

The existing Kopa design is now connected to Laravel 13 and MySQL. Public HTML, styles, photographs and logos live in `public/`. Homepage layout, colours, categories and imagery are preserved. The eight old sample offers are kept only as a historical example in `docs/examples/`; they are never seeded into the database or loaded on the live pages.

## Implemented in this first release

- Real registration, session login/logout, email verification, password reset, profile editing and password changes.
- Shop and Housing listings with draft/submission flows, server ownership checks, MySQL search and pagination, and annual housing prices.
- Up to four validated photos per post. Uploads are re-encoded as JPEG and stored privately; unpublished photos are restricted to their owner and authorized staff.
- Editing a post returns it to review. Members can withdraw posts or mark a published item sold / housing unavailable.
- Saved posts persist with the member account across devices. Comparison remains a browser convenience.
- Kopa-branded `/admin` dashboard, review queue, approve/reject/remove actions, account suspension/restoration, category visibility and an activity log.
- Owner, administrator, moderator and member access boundaries. Staff roles are never accepted from registration or profile forms.

Jobs remains coming soon. Messaging, reports, SMS/corper/agent verification, payments, plans, promotions and production email delivery are not implemented in this milestone. Email verification only confirms an email address. Contact forms still prepare drafts and require an owner-supplied contact recipient.

## Run on this Windows computer

The local development setup uses a separate PHP 8.4 runtime and MySQL 8.4 instance, without replacing XAMPP. Machine-specific paths are in the ignored `.local/` directory, and database credentials are in ignored `.env` files. MySQL binds to loopback on port 3307. The website binds to loopback on port 2031.

1. Double-click `START-WEBSITE.cmd`, or run `node serve.cjs` from this folder.
2. Visit `http://127.0.0.1:2031/` and `http://127.0.0.1:2031/account.html`.
3. In a terminal in this folder, run `.\KOPA-CONSOLE.cmd kopa:create-admin` to choose your owner name, email and password using hidden password prompts. There is no default admin password.
4. Sign in with that owner account, then visit `http://127.0.0.1:2031/admin`.

The convenience launcher starts the private MySQL instance if necessary. Stop the web preview with Ctrl+C. It does not stop MySQL or change unrelated local services. For manual database shutdown, use its `mysqladmin` binary with the private `mysql-root.ini` in the local runtime folder and the `shutdown` command; never pass passwords in shell arguments.

Opening an HTML file directly or serving it from a static-only server no longer supplies the backend. The Laravel server is needed for account, listing and admin functions.

Local email uses Laravel's log transport. Verification and reset links are written to `storage/logs/laravel.log`, not sent to an inbox. Keep this file private. The owner creation command establishes the local owner without requiring a mail provider. Ordinary members still require verification before posting.

For additional staff, first register and verify their member account. A trusted server operator can run `php artisan kopa:staff member@example.com moderator` (or `admin`, or `member` to remove staff access). The command asks for confirmation, records the change and ends the affected account's sessions. It cannot change owner roles.

## Install on another computer or server

Requires PHP 8.3+ with Laravel's standard extensions, PDO MySQL, GD, Fileinfo, Mbstring, OpenSSL, cURL, DOM/XML and Composer; MySQL 8.4 is the tested database. Node is only needed for the optional local launcher and frontend reference check. There is no frontend package build step.

```sh
composer install
cp .env.example .env
# Privately configure DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD.
php artisan key:generate
php artisan migrate --seed
php artisan kopa:create-admin
php artisan kopa:check
php artisan serve --host=127.0.0.1 --port=2031
```

Create the database and a database-specific user first. Do not use the MySQL root account for the application. The seeder creates the eight launch categories only. It does not create accounts, fake offers or default passwords. Keep the generated `APP_KEY` stable; rotation requires an explicit migration/session plan.

## Verification

Tests require a dedicated database whose name ends in `_test`, or in-memory SQLite. The guard runs before database refreshes. Copy `.env.example` to `.env.testing` and set the separate test credentials before running tests. Never point tests at the live database.

```sh
php artisan test --compact
vendor/bin/pint --test
node scripts/check-frontend.cjs
composer audit
```

The GitHub workflow runs tests against an isolated MySQL 8.4 service. It does not deploy the application. See `VALIDATION.md` for the actual local results and `docs/DEPLOYMENT.md` for hosting setup.

## Project layout

| Location | Purpose |
| --- | --- |
| `public/index.html` | Homepage document shell; rendered by the existing frontend JavaScript |
| `public/assets/js/app.js` and `api.js` | Current page layouts and same-origin session API client |
| `app/Http/Controllers/` | Account, listing and staff actions |
| `app/Services/ListingEditor.php` | Transactional listing changes and normalized private photos |
| `app/Models/` | Users, categories, listings, media and audit records |
| `resources/views/admin/` | Server-rendered Kopa admin interface |
| `database/migrations/` and `seeders/` | Versioned MySQL schema and launch taxonomy |
| `routes/web.php` | CSRF-protected API, media access and staff routes |
| `tests/Feature/KopaBackendTest.php` | Account, ownership, moderation, search and upload tests |

Earlier browser-only profiles, posts and reviews are not silently imported or treated as authenticated data. A reviewed, explicit import flow can be added later. Existing comparison preferences remain local. `docs/FRONTEND-PROTOTYPE.md` records the earlier prototype behavior and is historical documentation.
