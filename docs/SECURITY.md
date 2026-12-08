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

## Store computers and records
- A staff PIN is hashed, limited to 5 tries (then locked 15 minutes) and 10 a minute per computer, and audited. It never signs anyone in and adds no permission.
- A shared computer account can change only the store entry routes (`inventory.station`), never approves, and needs an open PIN batch for each entry.
- The stock ledger, payment allocations and the audit log refuse updates in the database; payments refuse deletion.

## Open

- The audit log has no purge; plan disk for it.
- Image scans (Trivy) have not been run for this application; do so before the first release.
