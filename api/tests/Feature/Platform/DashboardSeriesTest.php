<?php

use App\Models\AuditLog;

it('counts changes for each of the last 14 business days, only for users who may read the audit log', function () {
    actingAsRole('auditor', ['dashboard.view', 'audit.view']);
    // 02:00 on 11 January in Dhaka, still 10 January in UTC.
    $this->travelTo('2030-01-10 20:00:00');
    foreach (['2030-01-10 18:30:00', '2030-01-10 17:30:00', '2029-12-20 00:00:00'] as $at) {
        AuditLog::query()->toBase()->insert(['event' => 'probe', 'created_at' => $at]);
    }

    $days = $this->getJson('/api/v1/dashboard')->assertOk()->json('series.changes_by_day');

    expect($days)->toHaveCount(14)
        ->and($days[13])->toBe(['date' => '2030-01-11', 'count' => 1])
        ->and($days[12])->toBe(['date' => '2030-01-10', 'count' => 1])
        ->and(array_sum(array_column($days, 'count')))->toBe(2);

    actingAsRole('viewer', ['dashboard.view']);
    $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonMissingPath('series.changes_by_day');
});
