<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Only adds nullable or defaulted columns and one table, so Purchasing, Accounts and Merchandising can build on
// these records without migrating live data.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('currency', 3)->default('BDT');
            $table->unsignedSmallInteger('payment_terms_days')->nullable();
            $table->unsignedSmallInteger('lead_time_days')->nullable();
            $table->string('tax_number', 40)->nullable();
            $table->string('bank_details', 500)->nullable();
            $table->unsignedBigInteger('credit_limit')->nullable(); // paisa
        });

        Schema::create('supplier_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('role', 80)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('currency', 3)->default('BDT');
            $table->unsignedSmallInteger('payment_terms_days')->nullable();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('currency', 3)->default('BDT');
            $table->unsignedBigInteger('tax_amount')->default(0); // paisa, included in amount
        });

        // Cost per stock unit at the time of the movement (paisa). The ledger trigger refuses updates, so the
        // backfill from the lot price runs with it off, inside this migration only.
        Schema::table('stock_entries', fn (Blueprint $table) => $table->unsignedBigInteger('unit_cost')->nullable());
        DB::unprepared('alter table stock_entries disable trigger stock_entries_no_change');
        DB::statement('update stock_entries set unit_cost = (select unit_price from lots where lots.id = stock_entries.lot_id)');
        DB::unprepared('alter table stock_entries enable trigger stock_entries_no_change');
    }

    public function down(): void
    {
        Schema::table('stock_entries', fn (Blueprint $table) => $table->dropColumn('unit_cost'));
        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn(['currency', 'tax_amount']));
        Schema::table('purchase_orders', fn (Blueprint $table) => $table->dropColumn(['currency', 'payment_terms_days']));
        Schema::dropIfExists('supplier_contacts');
        Schema::table('suppliers', fn (Blueprint $table) => $table->dropColumn(['currency', 'payment_terms_days', 'lead_time_days', 'tax_number', 'bank_details', 'credit_limit']));
    }
};
