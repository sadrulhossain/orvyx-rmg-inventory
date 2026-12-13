# Restoring a backup

A backup is a dated folder (`YYYYMMDD-HHMMSS`) with `database.sql.gz`, `uploads.tar.gz`, `oauth-keys.tar.gz` and `manifest.json`.
`php artisan backup:run` and the admin page **Backups** write them to `BACKUP_PATH` (production: the `backups-data` volume) and remove folders older than the setting **Days to keep backups**.
`scripts/backup.sh` writes the same file names, so one restore procedure serves both.

## Before you rely on a backup
1. Open **Backups** and press **Verify** (or `php artisan backup:verify [name]`). It checks every file against the checksums in `manifest.json`, restores the dump into a scratch database, compares the ledger entry count, the total stock and a hash of every balance per lot and location with the figures taken when the backup was made, and drops the scratch database.
2. Copy the folder off the server. The `backups-data` volume lives on the same machine as the database.
3. Keep `.env.prod` (it holds `APP_KEY`) somewhere safe. It is not in a backup.

## Restore (replaces the live database and uploads)
1. Tell people to stop working. Pick the folder to restore and verify it first (above).
2. From the repository root on the server, with the stack up:
   `sh scripts/restore.sh <path to the backup folder>` (a backup made in the app is under the `backups-data` volume; copy the folder out of the php container first with `docker compose -f docker-compose.prod.yml --env-file .env.prod cp php:/var/backups/orvyx/<name> ./restore-<name>`).
3. Type `yes` when asked. The script loads the dump, replaces the uploads and OAuth keys, and restarts php, the queue and the scheduler.
4. Sign in and check: **Stock** and **Stock ledger** totals against `manifest.json` (`figures.total`, `figures.entries`), and open one lot and one attachment.
5. On a new server: install the stack with the same `.env.prod` (same `APP_KEY`), start it, then run the steps above.

## Notes
- The dump is plain SQL made with `pg_dump --clean --if-exists --no-owner`, so it restores onto an existing database of the same app version. Restore into the same version of the application, then run `php artisan migrate` if you are upgrading afterwards.
- Verification needs the database user to create databases (the `POSTGRES_USER` of the stack does).
- Approval steps (`approval_steps`) are part of the dump, so who approved what survives a restore.
