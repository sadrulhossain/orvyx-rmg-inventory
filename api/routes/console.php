<?php

use App\Support\Backups;
use App\Support\Payments;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('payments:notify-overdue', function () {
    $this->info(Payments::notifyOverdue().' overdue invoices reported.');
})->purpose('Tell those who watch payments about newly overdue invoices');

Schedule::command('payments:notify-overdue')->dailyAt('08:00')->timezone((string) config('inventory.timezone'));

Artisan::command('backup:run', function () {
    $manifest = Backups::run();
    $this->info("Backup {$manifest['name']} written to ".Backups::path().'.');
})->purpose('Write a database dump and a copy of the files to the backup folder, and prune old backups');

Artisan::command('backup:verify {name? : the backup folder name; the newest when left out}', function (?string $name = null) {
    $name ??= Backups::all()[0]['name'] ?? null;

    if ($name === null) {
        $this->error('There are no backups.');

        return 1;
    }

    $result = Backups::verify($name);

    foreach ($result['checks'] as $c) {
        $this->line(($c['ok'] ? 'ok    ' : 'FAIL  ').$c['check'].': '.$c['detail']);
    }

    return $result['ok'] ? 0 : 1;
})->purpose('Check a backup: checksums, then a test restore into a scratch database');
