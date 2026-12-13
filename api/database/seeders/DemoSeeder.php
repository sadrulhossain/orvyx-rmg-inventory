<?php

namespace Database\Seeders;

use App\Models\Buyer;
use App\Models\Location;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Style;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Support\Payments;
use App\Support\Purchasing;
use App\Support\Receiving;
use App\Support\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Made-up records for a demonstration, entered through the same rules as real ones. Not part of DatabaseSeeder:
 * run `php artisan db:seed --class=DemoSeeder` on a demonstration installation only. It refuses to run in
 * production or on a database that already has buyers.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo data is not for a production installation.');
        }

        if (Buyer::query()->exists()) {
            $this->command?->warn('There are buyers already; demo data was not added.');

            return;
        }

        $admin = User::role((string) config('access.superadmin_role'), ModuleSeeder::GUARD)->first()
            ?? throw new RuntimeException('Seed the application first: there is no superadmin.');
        Auth::shouldUse(ModuleSeeder::GUARD);
        Auth::guard(ModuleSeeder::GUARD)->setUser($admin);

        DB::transaction(fn () => $this->fill());
    }

    private function fill(): void
    {
        $day = fn (int $ago): string => now((string) config('inventory.timezone'))->subDays($ago)->toDateString();

        $metre = Unit::query()->firstOrCreate(['code' => 'm'], ['name' => 'Metre']);
        $piece = Unit::query()->firstOrCreate(['code' => 'pcs'], ['name' => 'Pieces']);
        $material = function (string $code, string $name, string $division, Unit $unit, ?string $reorder = null): Material {
            $category = MaterialCategory::query()->firstOrCreate(['name' => "Demo {$division}"], ['division' => $division]);

            return Material::query()->create(['code' => $code, 'name' => $name, 'material_category_id' => $category->id, 'unit_id' => $unit->id, 'reorder_level' => $reorder]);
        };
        $jersey = $material('DEMO-FAB-1', 'Cotton single jersey 160 GSM', 'fabric', $metre, '500');
        $button = $material('DEMO-TRM-1', 'Button 18L', 'trims', $piece, '2000');
        $shirt = $material('DEMO-FG-1', 'Finished polo shirt', 'finished_goods', $piece);

        $place = fn (string $code, string $name, string $division): Location => Location::query()->create(['code' => $code, 'name' => $name, 'division' => $division]);
        $rack = $place('DEMO-F1', 'Fabric rack 1', 'fabric');
        $bin = $place('DEMO-T1', 'Trims bin 1', 'trims');
        $bay = $place('DEMO-G1', 'Finished goods bay', 'finished_goods');

        $buyer = Buyer::query()->create(['code' => 'DEMO-B1', 'name' => 'Demo Buyer Ltd']);
        $mill = Supplier::query()->create(['code' => 'DEMO-S1', 'name' => 'Demo Knit Mill']);
        $style = Style::query()->create(['code' => 'DEMO-ST1', 'name' => 'Polo shirt', 'buyer_id' => $buyer->id]);
        $order = Order::query()->create(['number' => 'DEMO-1001', 'buyer_id' => $buyer->id, 'style_id' => $style->id, 'order_date' => $day(40), 'ship_date' => $day(-30)]);
        $order->forceFill(['status' => 'confirmed'])->save();

        $purchase = Purchasing::createOrder(['supplier_id' => $mill->id, 'order_id' => $order->id, 'order_date' => $day(35), 'ownership' => 'own']);
        Purchasing::setLines($purchase, [
            ['material_id' => $jersey->id, 'quantity' => '2000', 'unit_price' => 32000],
            ['material_id' => $button->id, 'quantity' => '10000', 'unit_price' => 150],
        ]);
        // Sample data has no one who asked, so the order is put straight into the state waiting for approval.
        $purchase->forceFill(['status' => 'submitted'])->save();
        Purchasing::moveOrder($purchase, 'approved');

        [$fabricLine, $buttonLine] = $purchase->lines()->get()->all();
        $delivery = Receiving::checkIn([
            'purchase_order_id' => $purchase->id, 'received_date' => $day(28), 'challan_number' => 'CH-778',
            'invoice_number' => 'DM-5521', 'invoice_date' => $day(28), 'invoice_amount' => 65500000,
            'lines' => [
                ['purchase_order_line_id' => $fabricLine->id, 'location_id' => $rack->id, 'quantity' => '2000', 'shade_lot' => 'A1'],
                ['purchase_order_line_id' => $buttonLine->id, 'location_id' => $bin->id, 'quantity' => '10000'],
            ],
        ]);
        Receiving::decide($delivery, 'approved');

        $request = Store::createRequest(['destination_type' => 'section', 'destination' => 'Cutting', 'order_id' => $order->id]);
        Store::setLines($request, [['material_id' => $jersey->id, 'quantity' => '1600']]);
        Store::moveRequest($request, 'submitted');
        Store::moveRequest($request, 'approved');
        Store::issue($request, ['issued_date' => $day(20), 'lines' => [
            ['lot_id' => (int) Store::available($request)[0]['lot_id'], 'location_id' => $rack->id, 'quantity' => '1600'],
        ]]);

        Store::receive(['material_id' => $shirt->id, 'location_id' => $bay->id, 'order_id' => $order->id, 'quantity' => '1200', 'received_date' => $day(5), 'source' => 'Finishing']);

        $payment = Payments::record([
            'direction' => 'supplier_payment', 'supplier_id' => $mill->id,
            'payment_method_id' => (int) PaymentMethod::query()->where('key', 'bank')->value('id'),
            'payment_date' => $day(10), 'transaction_number' => 'DEMO-TXN-1', 'amount' => 40000000,
            'allocations' => [['invoice_id' => (int) $delivery->getAttribute('invoice_id'), 'amount' => 40000000]],
        ]);
        Payments::decide($payment, 'approved');
    }
}
