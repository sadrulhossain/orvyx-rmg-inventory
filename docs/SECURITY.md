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

## Open

- The development CSP allows `'unsafe-inline'` and `'unsafe-eval'`; check the production policy before release.
- The audit log has no purge; plan disk for it.
- Image scans (Trivy) have not been run for this application; do so in the hardening phase.
