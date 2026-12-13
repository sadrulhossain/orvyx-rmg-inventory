<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesSeeder::class,
            // Each module seeds its own permissions + menu rows. Add new module seeders here.
            DashboardModuleSeeder::class,
            SettingsModuleSeeder::class,
            AccessModuleSeeder::class,
            AuditModuleSeeder::class,
            NotificationsModuleSeeder::class,
            UnitModuleSeeder::class,
            UnitConversionModuleSeeder::class,
            MaterialCategoryModuleSeeder::class,
            ColourModuleSeeder::class,
            SizeModuleSeeder::class,
            CertificationModuleSeeder::class,
            MaterialModuleSeeder::class,
            BuyerModuleSeeder::class,
            SupplierModuleSeeder::class,
            SupplierMaterialModuleSeeder::class,
            StyleModuleSeeder::class,
            OrderModuleSeeder::class,
            LocationModuleSeeder::class,
            RequisitionModuleSeeder::class,
            PurchaseOrderModuleSeeder::class,
            DeliveryModuleSeeder::class,
            InvoiceModuleSeeder::class,
            LotModuleSeeder::class,
            StockModuleSeeder::class,
            IssueRequestModuleSeeder::class,
            IssueModuleSeeder::class,
            StoreReceiptModuleSeeder::class,
            AdjustmentModuleSeeder::class,
            StockCountModuleSeeder::class,
            BackupModuleSeeder::class,
            PaymentModuleSeeder::class,
            BuyerInvoiceModuleSeeder::class,
            PaymentMethodModuleSeeder::class,
            ReportModuleSeeder::class,
            // <make:module seeders> new module seeders are added above this line
            SuperadminSeeder::class,
            OauthClientSeeder::class,
        ]);
    }
}
