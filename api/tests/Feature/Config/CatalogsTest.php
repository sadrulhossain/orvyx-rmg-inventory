<?php

use App\Support\PermissionCatalog;

it('moves every status only to a status its flow declares', function () {
    foreach (config('inventory.flows') as $name => $flow) {
        foreach ($flow as $from => $targets) {
            expect(array_diff($targets, array_keys($flow)))->toBe([], "{$name}.{$from}");
        }
    }
});

it('signs every stock movement', function () {
    foreach (config('inventory.movements') as $movement) {
        expect($movement['sign'])->toBeIn([-1, 0, 1]);
    }
});

it('grants only declared permissions to default roles', function () {
    $declared = array_keys(PermissionCatalog::all());

    foreach (config('permissions.grants') as $role => $names) {
        expect(array_diff($names, $declared))->toBe([], $role);
    }
});
