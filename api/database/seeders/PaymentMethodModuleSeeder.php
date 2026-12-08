<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;

/** Permissions are declared in config/permissions.php; this adds the menu entry and the starting records. */
class PaymentMethodModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Accounts', 'icon' => 'price', 'sort' => 40, 'children' => [
                ['title' => 'Payment methods', 'permission' => 'payment_methods.view', 'path' => '/payment-methods', 'icon' => 'list', 'sort' => 40],
            ]],
        ];
    }

    public function run(): void
    {
        parent::run();

        if (PaymentMethod::query()->doesntExist()) {
            foreach ((array) config('inventory.payments.methods') as $key => $name) {
                PaymentMethod::query()->create(['key' => $key, 'name' => $name]);
            }
        }
    }
}
