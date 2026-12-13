# Decisions

Log of architecture decisions. Format: `## NNN — Title` / Date / Decision / Why.

## 001 — API-only Laravel, one JSON error format
Routes live in `routes/api.php` under `/api/v1`. Every exception renders as `{"error": {"code", "message", "details"?}}` via `App\Exceptions\JsonErrorRenderer`; 5xx messages are hidden unless `APP_DEBUG`. Scramble serves docs at `/docs/api` (local only).

## 002 — PostgreSQL, no Redis
Cache, sessions and queue use the database drivers. Queue latency is polling based, which is enough at one factory's scale. Tests run in the php container against `<POSTGRES_DB>_testing`, never the dev database.

## 003 — Sign-in: Authorization Code + PKCE (Passport)
Public first-party client with fixed id `OAUTH_ADMIN_CLIENT_ID`, S256 only, no password grant. The admin origin proxies `/api/*` and `/oauth/token`, so no CORS is needed. Tokens live only in memory; a reload signs in again silently through the API session cookie.

## 004 — Authorization
Roles and permissions use guard `api`. Routes use `can:<permission>` or a policy; the superadmin passes through one `Gate::before`.

## 005 — Uploads
Stored on a volume shared by php, php-queue and nginx, with random server-side names; WebP variants are made by a queued job. nginx serves `/uploads/` as static files only.

## 006 — Frontend: one pnpm workspace, source-only packages
`@orvyx/tokens` (Tailwind 4 theme), `@orvyx/api-types` (generated from `packages/api-types/openapi.json`) and `@orvyx/api-client` are used by `web/admin`. Shared versions live in the workspace catalog.

## 007 — phpseclib 4.0.4 overrides Passport's 4.0.1 pin
2026-11-12. `laravel/passport` 13.11.0 requires 4.0.1, which has advisory PKSA-h7cz-q7zq-mdkt. `api/composer.json` requires `"4.0.4 as 4.0.1"` (raised from 4.0.3 on 2026-12-14 for two high advisories). Drop the alias when Passport allows 4.0.4.

## 008 — Seeding never undoes client changes
2026-12-07. Default roles are created on first install; a permission is granted to them only when it is first synced. Menu rows are found by a stable `key`; title, order, place, icon and visibility are never overwritten.

## 009 — Money, quantities, time
2026-12-07. Money is integer paisa shown as BDT; quantities are exact decimals (`config/inventory.php`). Timestamps are stored in UTC; business dates are read in Asia/Dhaka.
