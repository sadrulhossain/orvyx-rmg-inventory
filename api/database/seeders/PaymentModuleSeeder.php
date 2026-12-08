<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class PaymentModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Accounts', 'icon' => 'price', 'sort' => 40, 'children' => [
                ['title' => 'Payments', 'permission' => 'payments.view', 'path' => '/payments', 'icon' => 'price', 'sort' => 10],
                ['title' => 'Ageing and statements', 'permission' => 'payments.reports', 'path' => '/ageing', 'icon' => 'history', 'sort' => 30],
            ]],
        ];
    }
}
