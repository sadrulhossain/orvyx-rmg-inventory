<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Backups;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Routes are gated with `can:backups.manage` in routes/api.php. */
class BackupController extends Controller
{
    /** List backups, newest first, with the stock figures each was made at */
    public function index(): JsonResponse
    {
        return response()->json(['data' => Backups::all()]);
    }

    /** Make a backup now (database dump and files); older backups past the retention setting are removed */
    public function store(): JsonResponse
    {
        try {
            $manifest = Backups::run();
        } catch (RuntimeException $e) {
            return response()->json(['error' => ['code' => 'backup_failed', 'message' => $e->getMessage()]], 500);
        }

        Audit::record('backup.run', null, [], ['name' => $manifest['name']]);

        return response()->json(['data' => $manifest], 201);
    }

    /** Verify a backup: checksums, then a test restore into a scratch database compared with the figures taken at backup */
    public function verify(string $name): JsonResponse
    {
        try {
            $result = Backups::verify($name);
        } catch (RuntimeException $e) {
            return response()->json(['error' => ['code' => 'not_found', 'message' => $e->getMessage()]], 404);
        }

        Audit::record('backup.verify', null, [], ['name' => $name, 'ok' => $result['ok']]);

        return response()->json(['data' => $result]);
    }
}
