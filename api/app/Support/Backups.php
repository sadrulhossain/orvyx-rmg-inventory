<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Backups: a database dump, a copy of the uploaded files and the OAuth keys, in a dated folder under BACKUP_PATH.
 * The folder has the same file names as scripts/backup.sh, so scripts/restore.sh restores it (docs/RESTORE.md).
 * A manifest holds the checksums and the stock figures at backup time; verifying checks both, and restores the dump
 * into a scratch database to prove it loads and gives the same stock and ledger figures.
 */
final class Backups
{
    private const FILES = ['database.sql.gz', 'uploads.tar.gz', 'oauth-keys.tar.gz'];

    private const NAME = '/^\d{8}-\d{6}$/';

    public static function path(): string
    {
        return rtrim((string) config('backup.path'), '/\\');
    }

    /** @return array<string, mixed> the manifest */
    public static function run(): array
    {
        $name = Carbon::now((string) config('inventory.timezone'))->format('Ymd-His');
        $dir = self::path().'/'.$name;

        if (! is_dir($dir) && ! mkdir($dir, 0700, true)) {
            throw new RuntimeException('The backup folder cannot be created.');
        }

        $db = self::db();
        self::sh('pg_dump -h "$H" -p "$P" -U "$U" --no-owner --clean --if-exists "$D" | gzip -9 > "$OUT"', $db + ['OUT' => "{$dir}/database.sql.gz"]);
        self::sh('tar -C "$SRC" -czf "$OUT" .', ['SRC' => self::uploads(), 'OUT' => "{$dir}/uploads.tar.gz"]);

        $keys = array_map('basename', glob(storage_path('oauth-*.key')) ?: []);
        self::sh('tar -C "$SRC" -czf "$OUT" '.($keys === [] ? '--files-from /dev/null' : implode(' ', array_map('escapeshellarg', $keys))), ['SRC' => storage_path(), 'OUT' => "{$dir}/oauth-keys.tar.gz"]);

        // A dump that is empty or cut short is worse than none.
        self::sh('zcat "$IN" | tail -n 5 | grep -q "PostgreSQL database dump complete"', ['IN' => "{$dir}/database.sql.gz"]);

        $manifest = [
            'name' => $name,
            'created_at' => now()->toIso8601String(),
            'database' => $db['D'],
            'files' => array_map(fn (string $f) => ['file' => $f, 'bytes' => filesize("{$dir}/{$f}"), 'sha256' => hash_file('sha256', "{$dir}/{$f}")], self::FILES),
            'figures' => self::figures(),
        ];
        file_put_contents("{$dir}/manifest.json", json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        self::prune($name);

        return $manifest;
    }

    /** @return list<array<string, mixed>> newest first */
    public static function all(): array
    {
        $found = [];

        foreach (glob(self::path().'/*', GLOB_ONLYDIR) ?: [] as $dir) {
            if (preg_match(self::NAME, basename($dir)) === 1 && is_file("{$dir}/manifest.json")) {
                $found[] = json_decode((string) file_get_contents("{$dir}/manifest.json"), true);
            }
        }

        usort($found, fn (array $a, array $b) => strcmp($b['name'], $a['name']));

        return $found;
    }

    /** Deletes backups older than the retention setting, never the one just made. Returns how many went. */
    public static function prune(?string $keep = null): int
    {
        $limit = Carbon::now((string) config('inventory.timezone'))->subDays((int) Settings::get('backup_retention_days'))->format('Ymd-His');
        $removed = 0;

        foreach (glob(self::path().'/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $name = basename($dir);

            if ($name !== $keep && preg_match(self::NAME, $name) === 1 && strcmp($name, $limit) < 0) {
                self::sh('rm -rf -- "$DIR"', ['DIR' => $dir]);
                $removed++;
            }
        }

        return $removed;
    }

    /**
     * Checks the files against the manifest, then restores the dump into a scratch database and compares its stock and
     * ledger figures with the manifest. The scratch database is always dropped.
     *
     * @return array{name: string, ok: bool, checks: list<array{check: string, ok: bool, detail: string}>}
     */
    public static function verify(string $name): array
    {
        $dir = self::path().'/'.$name;

        if (preg_match(self::NAME, $name) !== 1 || ! is_file("{$dir}/manifest.json")) {
            throw new RuntimeException('There is no such backup.');
        }

        $manifest = json_decode((string) file_get_contents("{$dir}/manifest.json"), true);
        $checks = [];

        foreach ($manifest['files'] as $file) {
            $path = "{$dir}/{$file['file']}";
            $ok = is_file($path) && hash_file('sha256', $path) === $file['sha256'];
            $checks[] = ['check' => "Checksum of {$file['file']}", 'ok' => $ok, 'detail' => $ok ? 'matches' : 'missing or changed'];
        }

        $db = self::db();
        $scratch = 'verify_'.Str::lower(Str::random(10));

        try {
            self::sh('psql -h "$H" -p "$P" -U "$U" -d "$D" -v ON_ERROR_STOP=1 -q -c "create database $S"', $db + ['S' => $scratch]);
            self::sh('zcat "$IN" | psql -h "$H" -p "$P" -U "$U" -d "$S" -v ON_ERROR_STOP=1 -q > /dev/null', $db + ['S' => $scratch, 'IN' => "{$dir}/database.sql.gz"]);

            $restored = self::figures($scratch);

            foreach (['entries' => 'Ledger entries', 'total' => 'Total stock quantity', 'balances' => 'Balance per lot and location'] as $key => $label) {
                $ok = (string) $restored[$key] === (string) $manifest['figures'][$key];
                $checks[] = ['check' => "{$label} after test restore", 'ok' => $ok, 'detail' => $ok ? (string) $restored[$key] : "backup {$manifest['figures'][$key]}, restored {$restored[$key]}"];
            }
        } catch (RuntimeException $e) {
            $checks[] = ['check' => 'Test restore into a scratch database', 'ok' => false, 'detail' => $e->getMessage()];
        } finally {
            try {
                self::sh('psql -h "$H" -p "$P" -U "$U" -d "$D" -q -c "drop database if exists $S"', $db + ['S' => $scratch]);
            } catch (RuntimeException) {
                // Nothing more to do; the name starts with verify_ so it is easy to find and drop by hand.
            }
        }

        return ['name' => $name, 'ok' => ! in_array(false, array_column($checks, 'ok'), true), 'checks' => $checks];
    }

    /**
     * Stock and ledger figures: how many entries, their total, and a hash of every balance per lot and location.
     *
     * @return array{entries: int, total: string, balances: string}
     */
    public static function figures(?string $database = null): array
    {
        $connection = DB::connection();

        if ($database !== null) {
            config(['database.connections.verify' => [...config('database.connections.'.config('database.default')), 'database' => $database]]);
            DB::purge('verify');
            $connection = DB::connection('verify');
        }

        $row = $connection->selectOne(<<<'SQL'
            select count(*) as entries, coalesce(sum(quantity), 0)::numeric(20, 4) as total,
                   (select md5(coalesce(string_agg(lot_id || ':' || location_id || ':' || q, ',' order by lot_id, location_id), ''))
                    from (select lot_id, location_id, sum(quantity)::numeric(20, 4) as q from stock_entries group by lot_id, location_id having sum(quantity) <> 0) b) as balances
            from stock_entries
            SQL);

        if ($database !== null) {
            DB::disconnect('verify');
        }

        return ['entries' => (int) $row->entries, 'total' => (string) $row->total, 'balances' => (string) $row->balances];
    }

    /** @return array{H: string, P: string, U: string, D: string, PGPASSWORD: string} */
    private static function db(): array
    {
        $c = (array) config('database.connections.'.config('database.default'));

        return ['H' => (string) $c['host'], 'P' => (string) $c['port'], 'U' => (string) $c['username'], 'D' => (string) $c['database'], 'PGPASSWORD' => (string) $c['password']];
    }

    private static function uploads(): string
    {
        $path = (string) config('filesystems.disks.uploads.root', config('filesystems.disks.public.root'));

        return is_dir($path) ? $path : storage_path('app');
    }

    /** @param  array<string, string>  $env  values the command reads as "$NAME"; never spliced into the text */
    private static function sh(string $command, array $env): void
    {
        $process = Process::fromShellCommandline($command, null, $env);
        $process->setTimeout(900);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(trim($process->getErrorOutput()) ?: 'A backup step failed.');
        }
    }
}
