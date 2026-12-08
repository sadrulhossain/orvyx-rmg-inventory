<?php

use App\Support\Payments;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('payments:notify-overdue', function () {
    $this->info(Payments::notifyOverdue().' overdue invoices reported.');
})->purpose('Tell those who watch payments about newly overdue invoices');

Schedule::command('payments:notify-overdue')->dailyAt('08:00')->timezone((string) config('inventory.timezone'));
