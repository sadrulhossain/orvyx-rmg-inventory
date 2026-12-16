# Reference patterns

Copy these shapes, do not invent new ones. Reference module: Users (`User*` under `api/app`);
singleton reference: Settings. Paths below are relative to `api/app` unless noted.

## New module checklist
1. **Migration + Model**: `#[Fillable]`, `casts()`.
2. **Policy** `Policies/<Model>Policy.php`: one method per action, `$user->checkPermissionTo('<module>.<action>')`.
   Permission names are `<module>.<action>`; the superadmin passes via `Gate::before`.
3. **FormRequest** `Http/Requests/Api/V1/<Action><Model>Request.php`: `authorize()` returns
   `$this->user()?->can('<ability>', $model)` (403 comes before validation). `rules()` use `sometimes`
   for PATCH.
4. **Resource** `Http/Resources/Api/V1/<Model>Resource.php`: explicit field list, no model dumps.
5. **Controller** `Http/Controllers/Api/V1/<Model>Controller.php`: thin. Reads call `Gate::authorize()`; writes
   type-hint the FormRequest, `$model->update($request->validated())`, return the Resource. The first docblock
   line is the Scramble title. Never build error JSON by hand: `Exceptions/JsonErrorRenderer` shapes it.
6. **Routes** in `routes/api.php`, inside the `auth:api` group: `apiResource(...)->only([...])`, `apiSingleton`
   for one-row tables; no create/delete for seeded rows. Non-model routes use `->middleware('can:<perm>')`.
7. **Seeder** `database/seeders/<Module>ModuleSeeder.php` extends `ModuleSeeder` (menu rows; permissions and role
   grants are in `config/permissions.php`). Seed defaults with `firstOrCreate` so re-seeding never overwrites edits. Add it to `DatabaseSeeder`.
8. **Tests** `tests/Feature/<Module>/`: 401 anonymous, 403 missing permission, happy path, 422 validation
   (assert the field keys), seeder idempotence. Authenticate with `actingAsRole($role, [$perms])` (`tests/Pest.php`).

## Uploads
- `Services/MediaService`: `store($file, '<dir>')` returns the path kept in the model's `image` column;
  `describe($path)` goes in the Resource; `delete($old)` on replace or remove.
- Images upload through their own multipart endpoint: `POST|DELETE <resource>/{id}/image`
  (`SettingImageController`). Validate with `MediaService::imageRules()` (mime by content, size, dimensions).
- Files live at `<dir>/<random>/original.<ext>`; the queued `Jobs/GenerateWebpVariants` adds `<width>.webp`.

## Config and environment
- `env()` is read only in `config/*.php` (e.g. `config/uploads.php`).
- Tests force their environment in `tests/bootstrap.php` (testing DB, array cache, sync queue); compose env
  beats phpunit.xml. Each compose service lists its own `environment:` (see `x-php` in `docker-compose.yml`).

## Frontend
- Theme: import `tailwindcss` then `@orvyx/tokens/admin.css` in the app's one CSS file. Use token utilities (`bg-primary-600`, `text-ink`,
  `border-line`), never raw hex. New tokens go in packages/tokens, not in an app.
- Data: type API data with `components['schemas'][...]` from `@orvyx/api-types`; call the API with `@orvyx/api-client` (`createClient`), never raw fetch.
- Regenerate after API changes: `scramble:export` (migrated DB), then `pnpm generate:types`; commit both outputs.
- Tailwind only sees literal class names: map values to full class strings, do not build them with template pieces.

## Admin screens
- A CRUD screen is one entry in `web/admin/src/modules.tsx`: `key` (permission prefix), `path` (matches the menu row), `endpoint`, `columns`, `fields`. Add a page component only when the screen is not plain CRUD.
- Calls go through `src/api.ts`; use `can('x.y')` for UI gating, the API stays the authority.
- Shared pieces: `DataTable`, `FormField`, `ConfirmDialog`, `Toast`; do not add a second of any. `type: 'checkgroup'` with `optionsFrom` for many-of; `reorder` for drag ordering; single-record screens use `SettingsPage`.
- Reorder endpoints are `PUT <resource>/reorder {ids}`, registered before the resource route.

## Security gates
- `php artisan security:routes` (every `auth:api` route needs `can:` or a policy call), `scripts/check-secrets.sh`, `scripts/check-floors.mjs`. Do not add allowlist entries.
- nginx: include `snippets/security-headers.conf` in every server and every location that sets its own `add_header`.

## Production 
- Production lives in `docker-compose.prod.yml` + `docker/prod/` + `.env.prod`, never in the dev compose file. Images contain the code; nothing is bind-mounted except TLS certs. Do not publish ports other than 80/443.
- A new env variable: add it to the `x-php` (or service) `environment:` in the prod file, to `.env.prod.example` and to the production table in ENV.md. Required secrets use `${VAR:?message}`.
- A new service needs `restart: always`, a `healthcheck`, the `logging` anchor and a `depends_on` with `condition: service_healthy`.
- The php entrypoint migrates and caches config; seeders are run by hand (UPGRADE.md).
- Backups: `scripts/backup.sh` / `restore.sh`. Anything new that holds state (a volume) must be added to both.

## Modules
- **Scaffold a module**: `php artisan make:module Product` writes the model (with `Auditable`), migration, policy, requests, resource, controller, menu seeder and a test file, and registers
  permissions (`config/permissions.php`), routes (`routes/api.php`) and the seeder (`DatabaseSeeder`) at the `// <make:module ...>` markers. Run `pint`, `migrate`, `permissions:sync`, then the new tests.
- **Permissions** exist only in `config/permissions.php` (`modules` and default `grants`); `permissions:sync` applies them (`--prune` removes undeclared ones). A role can only receive permissions its editor holds.
- **Settings** exist only in `config/settings.php`: key, type, default, `rules`, `nested` rules, `public`. Read with `App\Support\Settings::get('key')`; write with `Settings::set([...])`.
  `secret` settings are encrypted, write-only and never public. Defaults are read from config until a value is stored, so there is nothing to seed.
- **Audit**: models use `App\Models\Concerns\Auditable`. Writes that skip model events (bulk updates, pivot syncs) call `App\Support\Audit::record($event, $subject, $old, $new)`.
  Sensitive attribute names are listed in `config/audit.php`; a model can add more with `auditRedacted(): array`. The table is append-only (model and database trigger).
- **Menus** are rows. A module seeder adds them; a client can rename, reorder and hide them, never create or delete them.
- **Rate limits** (`AppServiceProvider`): `api` 300 a minute per account on the signed-in group, `public` 60 a minute per address for anonymous reads, `login` 10 a minute per address and email.
  A new anonymous route joins the `public` group in `routes/api.php`.
- **Admin screens**: a CRUD module is one entry in `web/admin/src/modules.tsx`. `rowActions` add buttons per row, `rowCanEdit` / `rowCanDelete` refine permissions per row, a field's `when` hides it
  (and keeps it out of the request), `optionsFrom.filter` narrows fetched options. Pages that are not CRUD (audit log, settings) get their own route in `router.tsx`.

## Platform services (U3)
- **Lists**: `ListQuery::apply($query, $request, search: [...], sortable: [...], filters: [...])` gives `search`, `sort` / `-sort`, filters and `per_page` (max 100). Put it in one `<Module>List` class (see `UserList`) so the list and its export match.
  Admin: `search: true`, `filters`, and `sortable: true` on columns in the module config.
- **CSV out**: `Csv::download($name, $headers, $query->lazy()->map(...))` (UTF-8 BOM, formula cells neutralised). Admin: `csv: { export: true }`.
- **CSV in**: `CsvImport::run($file, $rules, $save, unique: [...])`, all or nothing with a line-by-line report; answer 422 when `errors` is not empty (see `UserCsvController`). Admin: `csv: { import: ['column', ...] }`.
  Register `<resource>/export` and `<resource>/import` before the resource route.
- **Attachments**: implement `Attachable` and `use HasAttachments` on the model and a key in `config/attachments.php`. Reading needs the model's `view` policy, changing needs `update`. Files are private (nginx refuses `/uploads/private/`).
  Admin: `attachments: '<key>'` on the module config.
- **Notifications**: declare a template in `config/notification_templates.php`, seed (`NotificationsModuleSeeder`), then `Notify::send($users, 'key', ['name' => ...], '/admin-path')`. Queued; in-app and email follow the template's switches.
- **Activity feed**: `<ActivityFeed />` or `<ActivityFeed type="User" id={1} />`; reads the audit log and shows only with `audit.view`.

## Charts and printing (U4)
- **Charts**: `<BarChart title data={[{ label, value }]} />`; `variant="columns"` for change over time, `variant="bars"` for named categories. One series, non-negative values, colour `--chart` (do not pass colours). Every chart carries its own table view.
  Send series from the API only to users who may read the underlying records (see `DashboardController`).
- **QR codes**: `<QrCode value="..." />` (UTF-8, black on white in both themes).
- **Printing**: the browser prints; "Save as PDF" is its own option, so there is no PDF library. Mount `<Printable>` and call `window.print()`, or use `<PrintDialog>` for a preview.
  `<PrintDocument title fields columns rows signatures />` is a one-off document with the letterhead from Settings; `<LabelSheet labels={[{ code, title, lines }]} />` is a QR label sheet.
  Admin: `labels: (row) => ({ code, title, lines })` on a module config adds "Print labels" for the rows on screen.

## Master data (RI1)
- **Dropdowns**: `GET <resource>/options` returns every row as `{id, label}` (needs `<module>.view`), registered before the resource route. Admin: `optionsFrom` on a form field, `optionsEndpoint` on a list filter.
- **Codes and names** are unique ignoring case: `new UniqueInsensitive(table, column, $ignore)` plus a `lower(column)` unique index.
- **Two-word resources** name their route parameter: `->parameters(['unit-conversions' => 'unitConversion'])`, or update requests cannot find the record.
- **CSV references**: `new CsvLookup(Model::class, 'code')` validates and resolves a cell that names another record.
- **Deleting**: foreign keys use `restrictOnDelete()`; the API answers 409 `in_use`. Give records that must stay selectable an `active` flag.
- **Starting records** (units, categories, certifications) are seeded only into an empty table.
- Create one table per `Schema::create` call with a literal name: static analysis reads columns from migrations.

## Orders and plans (RI2)
- **Detail pages**: when a record is more than a form (order, style), the list links to `/<module>/:id` with its own route in `router.tsx`; lists of lines are saved whole (`PUT .../lines`), the API adds, changes and removes to match, auditing each.
- **Rules** of a document live in one class (`App\Support\Orders`); status moves come from `config/inventory.php` flows, and a status with no next status is locked.
- **Calculated quantities** are worked out in PostgreSQL numerics (`App\Support\Requirements`), rounded up, never stored and never floats; the admin shows the strings it receives.

## Purchasing, receiving and stock (RI3)
- **Numbered documents**: `App\Support\Documents` gives the number (a database sequence), moves a status along its flow (approve and reject need `<module>.approve` and record who) and notifies approvers.
- **Stock** changes only through `App\Support\Stock::post()` with a movement type from `inventory.movements`; the table refuses updates and deletes. Lock the lot and check `Stock::holds()` before taking out.
- **Nothing enters stock unapproved**: a check-in is pending; approval creates one lot per line and posts the receipts. Damaged quantity is recorded on the line only.
- **Over-delivery** is limited by `inventory.over_receipt_percent`, counting check-ins still pending.
- **Money in the admin** is typed in taka and sent as paisa with `toPaisa()` (no floating point); `toForm`/`toPayload` on a module config convert in plain forms.

## Store (RI4)
- **Store rules** live in `App\Support\Store`: lock the lot (several: in id order), check `Stock::holds()`, post, then `Stock::warnIfLow()` for what went out.
- **Every issue has an approved request** and is made once; an issue to a section names its order.
- **What may not be issued** is decided only by `Store::refusal()`: certification (divisions in `inventory.certified_divisions`), blocked inspection results, another buyer's free-issue goods.
- **A permission-gated CSV import** that is not "create" sets `csv.importPermission` on the module config.

## Payments (RI5)
- **Payment rules** live in `App\Support\Payments`: only approved payments count, approved ones are corrected by a reversal, never edited or deleted.
- **Invoice paid, balance and status** are calculated (`Payments::withPaid()`, `Payments::status()`), never stored.
- **Currencies**: a payment has `currency` and `exchange_rate` (BDT per unit) and pays only invoices in that currency (supplier and buyer invoices each carry one). Statements and ageing are per currency, never summed across.
- **Scheduled work** is declared in `routes/console.php` with the factory's timezone; the php-scheduler service runs it.

## Reports and shared computers (RI6)
- **Who recorded an entry** is `Station::actorId()`, never `Auth::id()`, in any "…_by" column of a store document.
- **A new store entry route** that a shared computer may use is added to `inventory.station.writes`.
- **Reports** are queries on the ledger in `App\Support\Reports`; nothing is stored.

## Counts and reservations (RI7)
- **A count sheet** (`App\Support\StockCounts`) is a snapshot: lines hold the ledger balance up to `snapshot_entry_id`, so goods issued while people count are not variance. The sheet is blind while `open`; expected quantity and variance appear once submitted.
- **An approved variance** is posted with `Stock::post('adjustment', ...)` (source: the count line) and needs a reason per line; a negative one is refused if the lot no longer holds it.
- **Reservations** (`App\Support\Reservations`) are rows per order and material (a lot optional). What is still held is the active quantity minus what the order has had issued, calculated, never stored. They are released when the order closes or is cancelled (`Orders::setStatus`).
- **Issuing** calls `Reservations::assertIssuable()`: only other orders' reservations block, so an order uses its own first. Lock order is material, then lot (reserve and issue both follow it).

## Approvals and backups (RI8)
- **Approval rules** live in `App\Support\Approvals`, called from `Documents::move()` for the flows in `Approvals::FLOWS` (requisition, purchase order, adjustment, stock count). Nobody approves their own request; a rejection needs `reason`; an amount above `approval_<flow>_limit` (paisa) needs the `approval_<flow>_role` role. A new governed flow is added to `FLOWS`, gets its two settings, and a case in `Approvals::amount()`.
- **Every step** is a row in `approval_steps` (append-only) and an audit entry `approval.requested|approved|rejected`.
- **Backups** are `App\Support\Backups` (`backup:run`, `backup:verify`, the Backups page); the folder is `BACKUP_PATH` (config/backup.php), retention is the `backup_retention_days` setting. Shell steps pass values through the environment, never spliced into the command text.
- **A Pest test that needs another connection to see its data** (pg_dump) calls `DB::commit()`; the next test then rebuilds the database.
