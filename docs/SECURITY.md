# Security

Gates (part of `sh scripts/check.sh`): `php artisan security:routes`, `composer audit`, `sh scripts/check-secrets.sh`, `node scripts/check-floors.mjs`.

## Controls in place

| Area | Control |
|------|---------|
| Sign-in | PKCE S256 only; access token 1 h, refresh 30 d; tokens in memory only |
| Access | every admin route has a permission or policy; nobody can grant what they do not hold; the last superadmin is protected |
| Rate limits | signed-in 300/min per account, anonymous reads 60/min, login 10/min |
| Headers | CSP per vhost, frame, content-type and referrer headers; server versions hidden |
| CORS | closed unless `CORS_ALLOWED_ORIGINS` lists an origin |
| Uploads | images checked by content, random names, served as static files |
| Secrets | secret settings encrypted and write-only |
| Audit | append-only (model and database trigger), sensitive values redacted; sign-in and sign-out are not logged |
| Approvals | no self-approval, reason to reject, amount limit with senior role; every step kept (see below) |

## Store computers and records
- A staff PIN is hashed, limited to 5 tries (then locked 15 minutes) and 10 a minute per computer, and audited. It never signs anyone in and adds no permission.
- A shared computer account can change only the store entry routes (`inventory.station`), never approves, and needs an open PIN batch for each entry.
- The stock ledger, payment allocations and the audit log refuse updates in the database; payments refuse deletion.

## Approvals, counts, reservations and backups (RI7, RI8)
- Approving or rejecting a requisition, purchase order, stock adjustment or count variance needs the module's `.approve` permission and is refused to the person who submitted it, superadmin included. A rejection needs a reason. Above the amount limit set in Settings the senior role must approve. Each step is an append-only row (`approval_steps`) and an audit entry.
- A shared computer can enter and submit counts but never approves: any request with status `approved` or `rejected` is refused for a station account (`EnsureStationBatch`).
- Approved count variances reach the stock only as `adjustment` ledger entries with a reason; reservations never change a quantity, they only limit what other orders may issue.
- Backups (`backups.manage`, administrator only): the folder name is matched against `YYYYMMDD-HHMMSS` before any path is built, so a name cannot reach another folder; database name, host and password go to `pg_dump` and `psql` through the process environment, never into the command text. Backup folders are created `0700`.
- A backup holds every record, including password hashes and uploads: keep the `backups-data` volume and any off-server copy as private as the database. The dump is not encrypted.

## Gate results (2026-12-14, after RI8, `main` at the RI8 merge)

| Gate | Result |
|------|--------|
| `php artisan security:routes` | pass: every authenticated route has a permission or policy check |
| `sh scripts/check-secrets.sh` | pass |
| `node scripts/check-floors.mjs` | pass (17 floors checked) |
| `composer audit` | **fail: 10 advisories in 3 packages, listed below** |

| Package (locked) | Fixed in | Advisories |
|------------------|----------|------------|
| laravel/framework 13.45.0 | 13.46.0 | 6 medium: operator injection in two-argument `whereRelation()` / `wherePivot()`; `X-Forwarded-Prefix` accepted from trusted proxies (URL and Vite tag injection); memory exhaustion in validation messages with wildcard placeholders; open-redirect bypass in `enforceSameOrigin()` |
| lcobucci/jwt 5.6.1 | 5.7.0 | 1 medium: ECDSA `verify()` throws on some correctly sized signatures |
| phpseclib/phpseclib 4.0.3 | 4.0.4 | 2 high: ChaCha20-Poly1305 tag check skipped on the libsodium engine; unbounded PBES2/PBKDF2 key length (DoS). 1 medium: SSH2 `ping()` replays credentials |

Checked in this code base: nothing in `app`, `routes` or `database` calls `whereRelation()` or `wherePivot()`; nothing calls phpseclib directly (it arrives through Passport); the OAuth signing key is RSA, so the ECDSA advisory in lcobucci/jwt does not apply to it. Not checked: whether the `X-Forwarded-Prefix` advisories can be reached through the proxy setup (the API trusts `TRUSTED_PROXY_CIDR`). Treat all ten as open until the packages are raised; the gate stays red until then (a deliberate bump in `docs/VERSIONS.md`, and DECISIONS 007 for phpseclib).

## Open

- Raise laravel/framework, lcobucci/jwt and phpseclib to the fixed versions above, update `docs/VERSIONS.md`, and re-run `sh scripts/check.sh`.
- The audit log has no purge; plan disk for it.
- Image scans (Trivy) have not been run for this application; do so before the first release.
- Backups are not encrypted and live on the same host as the database; copy them off the server.
