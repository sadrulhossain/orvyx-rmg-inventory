<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class InvoiceModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Purchasing', 'icon' => 'cart', 'sort' => 20, 'children' => [
                ['title' => 'Supplier invoices', 'permission' => 'invoices.view', 'path' => '/invoices', 'icon' => 'receipt', 'sort' => 40],
            ]],
        ];
    }
}
