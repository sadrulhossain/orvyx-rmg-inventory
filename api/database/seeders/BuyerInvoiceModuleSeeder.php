<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class BuyerInvoiceModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Accounts', 'icon' => 'price', 'sort' => 40, 'children' => [
                ['title' => 'Buyer invoices', 'permission' => 'buyer_invoices.view', 'path' => '/buyer-invoices', 'icon' => 'receipt', 'sort' => 20],
            ]],
        ];
    }
}
