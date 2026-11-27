# Bitel Reports

Laravel 13 / PHP 8.3 application scaffold for authorized Bitel system connectivity through a future local MSuite bridge. It defaults to mock mode and does not connect to Bitel.

## Current implementation

- Laravel 13, Inertia 3, Vue 3, Tailwind 4 and an initial responsive connection dashboard.
- A `BitelConnectionInterface` with separate mock and MSuite bridge adapters.
- Loopback-only bridge URL validation, bearer token handling, TLS verification by default, timeouts, no automatic redirects and validated bridge request fields.
- Initial MariaDB migrations for allowed systems, settings, report types/requests, minimal request metadata, plus seed data for the three supplied destinations.
- Proposed bridge contract and deployment/security notes in `docs/`.

No real Bitel report endpoints or authentication have been invented. Demo requests are clearly marked simulated and contain no Bitel results.

## Authentication and initial administrator

The dashboard requires session login. Fortify provides login/logout and throttles repeated attempts; public registration and password reset are disabled. User passwords use Laravel's hash cast. Roles are `superadmin`, `admin`, `supervisor`, `distributor` and `authorized-user`, with CP/DF scopes stored separately. Create the initial administrator after migrations and seeders:

```sh
php artisan users:create-admin
```

The command interactively requests a unique email and confirmed password (minimum 12 characters with mixed case, numbers and symbols). No default account or password is created. The example environment encrypts sessions; enable secure cookies in production behind HTTPS. Two-factor authentication, password recovery, user management screens and assignment of granular scopes still need implementation.

## Not implemented yet

This is the first working foundation, not the complete system from the specification. Admin connection settings UI, request/queue workflow, report exports, WhatsApp webhook and sending, agent API, full audit/events schema, scheduled health checks/circuit breaker, and complete OpenAPI for Laravel endpoints remain to be built. The `ReportExecutionService` deliberately refuses to run without an authorized report adapter.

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
