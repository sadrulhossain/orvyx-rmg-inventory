<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Stock counts (blind, against a ledger snapshot) and stock reserved for orders. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('drop sequence if exists stock_count_numbers'); // migrate:fresh drops tables, not sequences
        DB::statement('create sequence stock_count_numbers');

        Schema::create('stock_counts', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->string('division', 40)->nullable();
            $table->foreignId('location_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('count_date');
            $table->string('status', 20)->default('open')->index();
            // The last ledger entry when the sheet was made: expected quantities are the balances up to here,
            // so goods issued while people count do not show up as variance.
            $table->unsignedBigInteger('snapshot_entry_id')->default(0);
            $table->string('note', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_count_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_count_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lot_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->decimal('expected_quantity', 18, 4);
            $table->decimal('counted_quantity', 18, 4)->nullable();
            $table->string('reason', 500)->nullable();
            $table->timestamps();
            $table->unique(['stock_count_id', 'lot_id', 'location_id']);
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->string('status', 20)->default('active')->index();
            $table->timestamp('released_at')->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignId('reserved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['order_id', 'material_id']);
        });

        DB::statement('alter table reservations add constraint reservations_quantity_positive check (quantity > 0)');
    }

    public function down(): void
    {
        foreach (['reservations', 'stock_count_lines', 'stock_counts'] as $table) {
            Schema::dropIfExists($table);
        }

        DB::statement('drop sequence if exists stock_count_numbers');
    }
};
