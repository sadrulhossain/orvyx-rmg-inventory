<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Purchasing, receiving and the stock ledger. Quantities are exact decimals, money is integer paisa. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['requisition_numbers', 'purchase_order_numbers', 'delivery_numbers', 'lot_numbers', 'return_numbers'] as $sequence) {
            DB::statement("drop sequence if exists {$sequence}"); // migrate:fresh drops tables, not sequences
            DB::statement("create sequence {$sequence}");
        }

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20);
            $table->string('name', 80);
            $table->string('division', 40);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        DB::statement('create unique index locations_code_ci_unique on locations (lower(code))');

        Schema::create('requisitions', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('needed_by')->nullable();
            $table->string('note', 500)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('requisition_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requisition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('requisition_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('order_date');
            $table->date('expected_date')->nullable();
            $table->string('ownership', 20)->default('own');
            $table->string('note', 500)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->foreignId('certification_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->unsignedBigInteger('unit_price')->default(0); // paisa per stock unit
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->string('number', 60);
            $table->date('invoice_date');
            $table->unsignedBigInteger('amount')->default(0); // paisa
            $table->timestamps();
        });
        DB::statement('create unique index invoices_supplier_number_unique on invoices (supplier_id, lower(number))');

        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('purchase_order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('buyer_id')->nullable()->constrained()->restrictOnDelete(); // free issue
            $table->foreignId('invoice_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('challan_number', 60)->nullable();
            $table->date('received_date');
            $table->string('note', 500)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('delivery_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_order_line_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4); // good quantity, goes into stock
            $table->decimal('damaged_quantity', 18, 4)->default(0); // refused, never in stock
            $table->string('shade_lot', 40)->nullable();
            $table->foreignId('certification_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('certificate_number', 80)->nullable();
            $table->timestamps();
        });

        Schema::create('lots', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->foreignId('delivery_line_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('ownership', 20)->default('own');
            $table->string('shade_lot', 40)->nullable();
            $table->foreignId('certification_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('certificate_number', 80)->nullable();
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->date('received_date');
            $table->string('inspection_result', 20)->nullable()->index();
            $table->timestamps();
        });

        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lot_id')->constrained()->restrictOnDelete();
            $table->date('inspected_date');
            $table->string('result', 20);
            $table->decimal('inspected_quantity', 18, 4)->nullable();
            $table->unsignedInteger('defect_points')->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('supplier_returns', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('lot_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->date('returned_date');
            $table->string('reason', 500);
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // The ledger: balances are sums of these rows. Nothing updates or deletes them.
        Schema::create('stock_entries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();
            $table->foreignId('lot_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('ownership', 20);
            $table->decimal('quantity', 18, 4); // signed
            $table->date('entry_date')->index();
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->unsignedBigInteger('created_by')->nullable(); // no key: the ledger outlives the user
            $table->timestamp('created_at')->useCurrent();
            $table->index(['lot_id', 'location_id']);
            $table->index(['source_type', 'source_id']);
        });
        DB::unprepared(<<<'SQL'
            create or replace function stock_entries_append_only() returns trigger language plpgsql as $$
            begin
                raise exception 'stock_entries is append-only';
            end;
            $$;
        SQL);
        DB::unprepared('create trigger stock_entries_no_change before update or delete on stock_entries for each row execute function stock_entries_append_only()');
    }

    public function down(): void
    {
        foreach (['stock_entries', 'supplier_returns', 'inspections', 'lots', 'delivery_lines', 'deliveries', 'invoices', 'purchase_order_lines', 'purchase_orders', 'requisition_lines', 'requisitions', 'locations'] as $table) {
            Schema::dropIfExists($table);
        }

        DB::unprepared('drop function if exists stock_entries_append_only()');

        foreach (['requisition_numbers', 'purchase_order_numbers', 'delivery_numbers', 'lot_numbers', 'return_numbers'] as $sequence) {
            DB::statement("drop sequence if exists {$sequence}");
        }
    }
};
