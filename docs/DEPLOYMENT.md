# Deploying Kopa

This release is built and tested locally. No hosting account has been purchased or configured, no domain has been connected, and no public deployment has been performed.

## Hosting compatibility

For the proposed Whogohost/GO54 Linux plan, obtain written confirmation of PHP 8.3+ for web and CLI, PDO MySQL, GD/JPEG/PNG/WebP, Fileinfo, Mbstring, OpenSSL, cURL and DOM/XML; Composer/SSH or an equivalent release upload workflow; Laravel rewrites; and an application root outside the web document root. Confirm MySQL version, CPU/RAM/process limits, inode limits, upload limits, SMTP availability and separate staging databases.

The app uses request-driven PHP, database sessions/cache and synchronous notification dispatch. It does not require Node in production, WebSockets, Redis, persistent queue workers or a one-minute scheduler. Add housekeeping and backups only at frequencies permitted by the plan. This does not establish a capacity guarantee; load test representative traffic on staging and monitor resource use.

Provider references: [shared plans](https://go54.com/shared-hosting/), [hosting conditions](https://go54.com/web-hosting-agreement/), [Laravel deployment requirements](https://laravel.com/docs/13.x/deployment).

## Release procedure

1. Use a staging subdomain with its own private database, storage and configuration. Set the web document root to `<release>/public`. If the panel cannot do that, have support configure a safe equivalent with all private application files outside the public directory. Do not upload the whole repository into `public_html` as publicly readable files.
2. Build from a known Git commit. Run `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction` using the same PHP compatibility target as the host. Do not upload the development `.env`, `.env.testing`, `.local`, test fixtures, logs, database dumps, or local runtime binaries.
3. Create a private production `.env` and a database-specific user. Configure `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<your-domain>`, `DB_CONNECTION=mysql`, database credentials, `SESSION_DRIVER=database`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `CACHE_STORE=database`, and `QUEUE_CONNECTION=sync`.
4. Set a real `MAIL_MAILER` and sender address, plus the appropriate SMTP/API configuration supported by Laravel. The default `log` mailer does not send mail. Verify signup, email verification and password reset from actual inboxes. Configure SPF/DKIM/DMARC with the provider as appropriate. Set `public/assets/js/config.js` contactEmail to a real support recipient; contact still opens an email draft.
5. Generate a new production `APP_KEY` once. Keep it private and backed up. Run `php artisan migrate --force`, `php artisan db:seed --force`, then `php artisan kopa:create-admin` interactively. There are no shipped owner credentials or public bootstrap endpoints.
6. Give only the application user write access to `storage/` and `bootstrap/cache/`. Store `storage/app/private/listings/` persistently across releases. Photos are served by the authorization-aware `/media/{id}` controller. Do not publish a symlink to private storage, enable execution of uploaded files, or remove media access checks.
7. Run `php artisan optimize` and `php artisan kopa:check --production`. Ensure the actual web-server PHP matches the CLI version and serves only `public/`. Verify the site root, `.html` URLs, `/api/v1/*`, `/media/*` and `/admin` over HTTPS. Check `.env`, source files, logs, private uploads and Composer files are inaccessible publicly. The preflight command is a local configuration check; it cannot prove that TLS, DNS, mail delivery or backups work.
8. Publish support details, retention periods, eligibility/usage rules and the account-deletion process before public registration. Configure backup retention and perform a restore test for both the database and uploaded photos. Hosting snapshots or GitHub source alone do not replace these backups.
9. Test as two separate members and a staff user: register/verify/reset, submit Shop and Housing photos, reject/resubmit/approve, browse/filter/save, edit back to moderation, close/withdraw, and suspend/restore. Confirm a third account cannot edit another member's records or view private drafts/photos.
10. Create the production release, confirm HTTPS and URLs, then point DNS at the host. Keep the previous release and an explicit database rollback or forward-fix plan. Switching old code back does not undo schema changes. Monitor errors, email failures, uploads, disk usage and traffic after launch.

## Backups and updates

Back up the MySQL database, private listing photos, and essential configuration secrets independently of release code. Encrypt and restrict backup access. Restore database and photo records from a consistent point in time. Do not regenerate APP_KEY on every deploy. Keep `composer.lock` in Git; apply supported dependency updates with tests and staging verification.

The old browser-only catalogue has no central database to transfer. The old eight illustrative offers must not be published as real inventory. Jobs, messaging, reports, paid plans and identity checks remain future work and must not be advertised as working services in this release.
