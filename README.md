# Bitel Reports

Laravel 13 / PHP 8.3 application scaffold for authorized Bitel system connectivity through a future local MSuite bridge. It defaults to mock mode and does not connect to Bitel.

## Current implementation

- Laravel 13, Inertia 3, Vue 3, Tailwind 4 and an initial responsive connection dashboard.
- A `BitelConnectionInterface` with separate mock and MSuite bridge adapters.
- Loopback-only bridge URL validation, bearer token handling, TLS verification by default, timeouts, no automatic redirects and validated bridge request fields.
- MariaDB migrations for allowed systems, settings, reports, connection checks, roles and CP/DF scope records.
- A dashboard with report/user counts, independent connectivity states, recent activity, alerts and a persistent light/dark preference.
- An administrator-only MSuite page for database-backed encrypted settings, connectivity tests, diagnostics, history and scheduled monitoring.
- Proposed bridge contract and deployment/security notes in `docs/`.

No real Bitel report endpoints or authentication have been invented. Demo requests are clearly marked simulated and contain no Bitel results.

## Authentication and initial administrator

The dashboard requires session login. Fortify provides login/logout and throttles repeated attempts; public registration and password reset are disabled. User passwords use Laravel's hash cast. Roles are `superadmin`, `admin`, `supervisor`, `distributor` and `authorized-user`, with CP/DF scope records stored separately.

The initial superadministrator is provisioned by a one-time migration from `INITIAL_ADMIN_EMAIL` and `INITIAL_ADMIN_PASSWORD`. Supply both through the server's protected environment before running migrations. The password is never stored in source control; the migration hashes it and does not reset an existing account. If neither value is set, the migration skips account creation. If only one is set, it stops with an error. The interactive `users:create-admin` command remains available when provisioning separately.

```sh
php artisan users:create-admin
```

The command interactively requests a unique email and confirmed password (minimum 12 characters with mixed case, numbers and symbols). No demo account or default password is seeded. The example environment encrypts sessions; enable secure cookies in production behind HTTPS. Two-factor authentication, password recovery, user management screens and enforcement/assignment of granular scopes still need implementation.

To create the supplied admin in another environment, first apply migrations, then run `php artisan users:provision-admin jordygongora11@gmail.com`. This interactive console command creates the account if absent or resets its password if present, then assigns the superadministrator role. Password input is hidden and is never placed in shell history.

After signing in as a superadministrator, use **Configuración MSuite** from the dashboard. Settings are saved in MariaDB and encrypted at rest with `APP_KEY`; the bridge token is never sent back to Vue. Only the superadministrator and administrator roles can open or update this screen. The proposed local bridge must still be installed by the VPS administrator. Apply pending schema changes with `php artisan migrate` after a backup and review.

The status page keeps separate bridge, MSuite, gateway and Bitel checks. The scheduler polls every minute but performs network checks only when the configured interval is due (5 minutes by default); checks do not run while disabled or in demo mode. Ensure the existing Laravel scheduler invokes `php artisan schedule:run` every minute. Readiness endpoints only report what the intermediary can actually verify.

## Not implemented yet

This is the first working foundation, not the complete system from the specification. User management screens and granular permission assignment, authorized system management, report request/queue workflow, report exports, WhatsApp webhook and sending, agent API, full audit/events schema, circuit breaker, and complete OpenAPI for Laravel endpoints remain to be built. The `ReportExecutionService` deliberately refuses to run without an authorized report adapter.

The bridge is external and absent. Laravel does not manage Docker or configure the VPS. See [MSuite integration](docs/MSUITE-INTEGRATION.md), [bridge contract](docs/BRIDGE-API-CONTRACT.md) and [WhatsApp setup](docs/WHATSAPP-SETUP.md).

## Local setup

Requirements: PHP 8.3 with `pdo_mysql`, Composer, Node.js, npm and MariaDB/MySQL. SQLite is not supported as the application database.

1. Create an empty MariaDB database and a dedicated user.
2. Copy `.env.example` to `.env`; set `APP_KEY`, `DB_*` and other environment values. Keep `BITEL_CONNECTION_MODE=mock` and `MSUITE_ENABLED=false`.
3. Install dependencies with `composer install` and `npm install`.
4. Run `php artisan key:generate`, `php artisan migrate --seed`, then `npm run build`.
5. Serve with the normal Laravel/PHP-FPM setup.

Configure the Laravel queue worker and scheduler as described in Laravel's deployment guidance when those modules are enabled. Do not run migrations against production without a backup and administrator review.

## Debian 12 deployment outline

Install PHP 8.3 FPM with required extensions (`pdo_mysql`, `mbstring`, `xml`, `curl`, `bcmath`, `ctype`, `fileinfo`, `openssl`, `tokenizer`, `json`), Composer, Node.js build tooling and MariaDB client. Deploy Laravel outside Docker, set ownership for `storage/` and `bootstrap/cache/`, point Nginx to `public/`, enforce HTTPS for the public site, and configure the queue worker and scheduler under the existing process manager. Keep `.env` readable only by the application administrator/runtime. Do not expose the bridge beyond loopback. No VPS settings are changed by this project.
