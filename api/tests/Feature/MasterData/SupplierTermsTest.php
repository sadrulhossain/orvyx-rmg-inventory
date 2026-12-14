<?php

use App\Models\Supplier;

it('keeps terms and several contacts on a supplier and replaces contacts on update', function () {
    actingAsRole('manager', ['suppliers.create', 'suppliers.update', 'suppliers.view']);

    $id = $this->postJson('/api/v1/suppliers', [
        'code' => 'S-9', 'name' => 'Mill', 'currency' => 'USD', 'payment_terms_days' => 30, 'lead_time_days' => 14,
        'tax_number' => 'BIN-1', 'credit_limit' => 500000,
        'contacts' => [['name' => 'Rina', 'role' => 'Sales'], ['name' => 'Karim', 'role' => 'Accounts', 'email' => 'k@example.com']],
    ])->assertCreated()->assertJsonPath('data.currency', 'USD')->assertJsonCount(2, 'data.contacts')->json('data.id');

    $this->patchJson("/api/v1/suppliers/{$id}", ['phone' => '01'])->assertOk()->assertJsonCount(2, 'data.contacts');
    $this->patchJson("/api/v1/suppliers/{$id}", ['contacts' => [['name' => 'Only']]])->assertOk()->assertJsonCount(1, 'data.contacts');
    expect(Supplier::query()->find($id)->contacts()->count())->toBe(1);
});

it('refuses an unknown currency and a contact without a name', function () {
    actingAsRole('manager', ['suppliers.create']);

    $this->postJson('/api/v1/suppliers', ['code' => 'S-8', 'name' => 'X', 'currency' => 'XXX', 'contacts' => [['role' => 'Sales']]])
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['currency', 'contacts.0.name']]]);
});

it('defaults a supplier to BDT with no terms', function () {
    actingAsRole('manager', ['suppliers.create']);

    $this->postJson('/api/v1/suppliers', ['code' => 'S-7', 'name' => 'Y'])->assertCreated()
        ->assertJsonPath('data.currency', 'BDT')->assertJsonPath('data.payment_terms_days', null)->assertJsonPath('data.contacts', []);
});
