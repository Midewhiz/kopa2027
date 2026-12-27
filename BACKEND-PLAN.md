# Kopa backend and live hosting plan

Status: original architecture proposal. Accounts, moderated Shop/Housing listings, saved posts and the first admin panel are now implemented locally; see README.md and VALIDATION.md for the delivered scope. Messaging, reports and later revenue features below remain proposals. No public hosting deployment has been performed.

## Recommended direction

Keep the restored homepage and the existing HTML/CSS/JavaScript presentation. Connect it to a server API instead of using browser storage as the source of truth. Add a separate Kopa-branded staff interface at `/admin`.

Recommended stack, subject to hosting confirmation: Laravel on a supported PHP release with MySQL. Prefer one origin for the website, API, and admin so browser sessions and deployment are simpler. Use framework authentication, authorization, validation, migrations, and password reset rather than writing these mechanisms from scratch. Pin supported framework and dependency versions when implementation starts.

```mermaid
flowchart LR
    Visitor[Corper website] --> App[Backend API and session authentication]
    Staff[Kopa admin] --> App
    App --> DB[(MySQL database)]
    App --> Media[Persistent listing photos]
    App --> Mail[Transactional email service]
```

The existing `.html` links can remain during integration. The production release must package only public frontend files and the framework public entry point in the web root. Keep application code, credentials, private uploads, logs, and database exports outside it.

## Hosting decision

The owner is considering Whogohost/GO54 and has not purchased a plan. A shared Linux plan is a candidate for a small pilot; its suitability is not yet confirmed. Storage alone cannot establish capacity. Obtain PHP, database, CPU, memory, concurrent process, inode, and traffic limits before selecting a plan.

GO54's published shared-hosting agreement prohibits unattended server processes and cron intervals below 15 minutes. Do not assume a Node server, WebSocket service, persistent queue worker, or Laravel's usual one-minute scheduler is available. An initial shared-hosting implementation should use ordinary PHP requests, paginated inbox refresh, and infrequent scheduled cleanup. Essential verification/reset email must not depend on a 15-minute batch. Revisit managed VPS or managed application hosting when instant chat, heavy uploads, or sustained background jobs become requirements.

Before buying, send support this question:

> I am building Kopa, a custom Laravel marketplace for NYSC members. Which Linux hosting plan supports PHP 8.3 or newer in both web and CLI, MySQL with PDO, Composer/SSH deployment, Laravel URL rewriting, and serving only Laravel's public directory? Please confirm available PHP extensions, CPU/RAM/process/inode/database limits, upload limits, SMTP or transactional email access, cron rules, and backup retention/restoration for both databases and uploaded photos. We will initially use request-based messaging without WebSockets or permanent background workers. Can we use a staging subdomain with a separate database, and migrate to a larger plan later?

Do not purchase a WordPress-specific product on the assumption that the original theme requires it. Kopa's current frontend runs without WordPress. The final backend will determine the required hosting configuration.

Sources checked 26 December 2026:

- [GO54 shared Linux plans](https://go54.com/shared-hosting/): plan names, storage, bandwidth, SSL, and database advertising. Promotional and renewal prices differ; verify checkout totals, taxes, and renewal cost before purchase.
- [GO54 web hosting agreement](https://go54.com/web-hosting-agreement/): resource, daemon, cron, and backup conditions. These restrictions affect shared-hosting architecture.
- [Laravel deployment requirements](https://laravel.com/docs/13.x/deployment): Laravel 13 requires PHP 8.3 or newer and the listed extensions; only the public entry point should be exposed.
- [Laravel scheduling](https://laravel.com/docs/13.x/scheduling): the usual scheduler setup runs every minute, so it cannot be assumed on this shared plan.

## First backend release

| Area | Member experience | Server responsibility |
| --- | --- | --- |
| Accounts | Register, verify email, sign in, reset password, edit profile | Secure sessions, password handling, rate limits, account suspension |
| Shop | Post photos, price, condition, state and area; edit or mark sold | Ownership checks, validation, moderation, shared searchable catalogue |
| Housing | Post roommate requests or rentals with annual contribution/rent | Housing-specific fields and validation; public general area only |
| Saved posts | Save and revisit on another device after signing in | Per-member saved records |
| Messages | Contact a seller and read replies in a private inbox | Participant authorization, unread state, pagination, abuse controls |
| Reports | Report a listing or abusive behavior | Moderation queue, staff resolution, audit history |
| Jobs | Remain coming soon | Optional explicit interest signup, consent and rate limits; no live jobs |

Use the eight category IDs from `assets/category-taxonomy.json`. Keep Shop and Housing as separate sections. Search prioritizes a selected area, then the state, with broader results explicitly identified rather than silently mixing locations. Store state and area separately.

Phone verification is a separate later integration requiring an SMS provider and budget. Never show a phone-verified, identity-verified, or agent-verified badge unless that specific check has actually succeeded. Account creation or email verification alone does not establish corper identity.

Launch rules proposed for implementation: new posts enter moderation, only approved posts appear publicly, and material edits to a published post return it to review. Staff rejection includes a reason the owner can read. These are product defaults to review before launch.

## Admin panel appearance and work

Use Kopa's sage green, supplied logo, clear typography, and a sidebar. Default view shows pending listings, open reports, active posts, and recent moderation activity, all backed by real database counts. Empty installations show zero and helpful empty states.

| Navigation | Main controls |
| --- | --- |
| Overview | Pending listing and report counts, recent activity |
| Listings | Filter Shop/Housing/status; inspect photos and details; approve, reject with reason, or remove |
| Members | Search accounts; inspect listing/report history; suspend or restore with reason |
| Reports | Review reported content, record decision, resolve or escalate |
| Categories and locations | Maintain taxonomy and area data; preserve references when deactivating entries |
| Staff and activity | Owner-managed staff roles, permission changes, and audit history |

Moderators handle listings and reports. Administrators manage taxonomy and account restrictions. The owner manages staff access. Ordinary members cannot access staff routes. Permissions apply on every server request, including direct API calls. Do not give staff a blanket private inbox viewer; any later evidence-access workflow needs explicit scope, justification, and auditing.

Paid plans, payment reports, boosted listings, full Jobs, vendor shops, social feeds, reviews, and broader content management are later work. Existing local reviews are not production trust signals. Comparison can remain a browser convenience.

## Proposed data model

This is a conceptual model, not an executable migration.

| Entity | Important fields and relationships |
| --- | --- |
| users | Unique normalized email, framework password hash, email verification, account status; private phone only if collected |
| profiles | User, display name, optional bio/avatar, state and area; optional service-year details with minimal collection |
| staff_roles | Server-assigned user role; changes restricted to owner and audited |
| states / areas | Area belongs to state; stable identifiers and active status |
| categories | Stable current category slug, section, label, active status |
| listings | Owner, category, title, description, NGN amount as integer minor units, state, area, status, timestamps |
| shop_details | Listing, item condition; no housing-only fields |
| housing_details | Listing, roommate/rental type, annual rent or contribution, availability; no item condition |
| listing_media | Listing, safe generated storage key, content type, size, dimensions, display order, access/approval status |
| saved_listings | User and listing; unique pair |
| conversations | Listing reference, timestamps; preserve history after listing withdrawal |
| conversation_members | Conversation and member; unique membership, last-read position |
| messages | Conversation, sender, text, timestamp; sender must be a participant |
| reports | Reporter, target listing/user/message, reason, status, staff resolution |
| moderation_actions | Actor, target, action, reason and timestamp; append-only audit events |
| jobs_interests | Consented email or member, consent timestamp/version and unsubscribe state, if enabled |

Use foreign keys, indexes for public category/location/status searches and message pagination, and unique keys for email and saved pairs. Exclude private account/contact fields from public serializers. General area is sufficient for public housing records; do not require exact home addresses at launch.

Listing lifecycle: draft -> pending -> published -> sold / withdrawn / expired. Staff can reject pending posts with a reason, or remove published posts. Owners can revise rejected posts and resubmit. The server checks permitted transitions; client-supplied approval flags and owner IDs are never authoritative. Housing uses a suitable closed/unavailable label in its interface rather than calling a room sold.

## Proposed API outline

Routes below describe contracts to implement, not working endpoints. All writes require validation; authenticated writes require session authentication, CSRF protection and permission checks. Apply rate limits to auth, messaging, reporting and uploads.

| Route group | Proposed operations | Access |
| --- | --- | --- |
| /auth/* | Register, sign in/out, verify email, request/complete reset | Appropriate guest/member flows; expiring verification/reset tokens |
| GET /api/v1/categories and /locations | Read active taxonomy and locations | Public |
| GET /api/v1/listings | Paginated search by section, category, state, area, price and sort | Public; approved published only |
| GET /api/v1/listings/{id} | Public details | Published only; owner/staff preview uses separate authorization |
| /api/v1/me | Read/update own profile | Member |
| /api/v1/me/listings | List/create/edit own posts, submit or close | Member owner; no direct publish permission |
| /api/v1/me/listings/{id}/media | Upload/reorder/remove own listing photos | Member owner; enforce type, size and count limits |
| /api/v1/me/saved | List, add and remove favorites | Member; server derives user from session |
| /api/v1/conversations | Start listing conversation, list own inbox | Member participants; block suspended senders |
| /api/v1/conversations/{id}/messages | Paginated reads and text replies | Participants only; enforce sender membership |
| POST /api/v1/reports | Submit report | Signed-in member, rate limited |
| POST /api/v1/jobs-interest | Optional consented interest registration | Rate limited; generic duplicate response |
| /api/v1/admin/* | Review posts/reports, restrict accounts, manage taxonomy and staff | Specific staff capability; audit mutations |

Return a consistent `{data, meta}` envelope for collections and field-level validation errors. Define pagination bounds and allowed sort/filter values before frontend integration. Sanitize displayed text and use structured media URLs; user content must never be inserted as executable HTML.

## Implementation sequence and acceptance

1. Foundation: choose supported runtime after the host response, install local PHP/Composer/database tooling, create app configuration and migrations, and seed only real taxonomy/locations. Separate development, staging and production secrets.
2. Accounts: implement registration, email verification, sessions, reset, profiles and suspension. Test that another member cannot edit a profile, self-assign a staff role, or use invalid/expired tokens.
3. Listings: implement Shop/Housing validation, photo processing, search, moderation states, and ownership. Verify unpublished posts stay private and uploads cannot execute as server code. Cap image size/count, generate filenames, strip unnecessary metadata, and keep pending files out of public access.
4. Frontend: replace catalogue/account/post-ad/favorite storage calls with the API. Show real loading, empty and error states. Production must not silently fall back to sample offers after API errors. Preserve the restored homepage layout.
5. Admin and safety: implement the queues, role permissions, reports and audit history. Test direct endpoint access as guest, member, moderator and owner; test CSRF and suspended-user behavior.
6. Messaging: implement participant-only inbox and replies with bounded refresh and pagination. Test third-party conversation access, withdrawn listings, blocked/suspended senders, and duplicate submissions.
7. Release: run end-to-end journeys with two separate member accounts and a moderator on staging. Verify registration email/reset delivery, publishing, search, saves, cross-device data, reporting and moderation. Perform a real backup/restore exercise for database and photos before DNS cutover.

## Moving to live hosting

Keep the GitHub repository as the code source; hosting runs a deployed release. GitHub itself does not supply Kopa's production database, authentication or uploaded-photo storage. Git pushes alone will not deploy unless we deliberately configure a deployment mechanism.

1. Purchase a confirmed compatible plan and a domain owned by Kopa. Obtain secure hosting access and create a staging subdomain, separate database and restricted database user.
2. Build a release from a known commit. Install locked production dependencies, configure private environment values, run migrations, set writable persistent storage, and create the owner account through a controlled setup command. Never ship a default admin password or a public setup route.
3. Deploy the existing public assets with the application public entry point. Configure URL rewrites, HTTPS, private files, upload execution restrictions, server logging, and debug-off settings. Configure real mail delivery and domain email authentication.
4. Validate staging and establish independent backups of both database and media. Record restoration commands, retention, storage limits and the release rollback procedure. Database migrations need their own rollback/forward-fix plan; restoring old code alone does not undo a schema change.
5. Configure production credentials and domain, enable TLS, verify auth/email URLs, then change DNS. Monitor errors and email delivery after cutover. Preserve an identified previous release for rollback.

The eight sample listings must not enter the production catalogue as real offers. Visitor posts/profiles currently live only in that visitor's browser. There is no shared database to transfer and no real account passwords to migrate. Any future import must be explicit: the user signs in, previews their own browser records, submits them as drafts, and uploads valid photos for moderation. Do not automatically import local reviews, verification claims, or staff privileges.

## Decisions to settle before release

- Hosting plan and verified capabilities; domain; backup location and retention.
- Sign-in policy, email delivery provider, corper eligibility checks and any SMS provider/budget.
- Final photo limits, listing expiry, housing availability fields and moderation staffing.
- Whether to enforce the proposed three free Shop posts per month at launch, and how a month and counted post are defined. No paid plan entitlement without an implemented, verified billing system.
- Published privacy, safety, reporting, retention and account-deletion rules reflecting actual behavior.

The vision/revenue PDF informs this plan. Its future features and revenue ideas do not automatically authorize launching paid features, identity checks, or extra data collection.
