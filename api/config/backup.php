<?php

/*
| Where backups are written (App\Support\Backups). In production this is the `backups-data` volume; keep a copy off the
| server as well. Retention (days) is a setting: backup_retention_days.
*/
return [
    'path' => env('BACKUP_PATH', storage_path('app/backups')),
];
