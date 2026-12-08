<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Issues, returns to store, transfers, adjustments and receipts of finished goods and scrap. */
return new class extends Migration
{
    private const SEQUENCES = ['issue_request_numbers', 'issue_numbers', 'store_return_numbers', 'transfer_numbers', 'adjustment_numbers', 'store_receipt_numbers'];

    public function up(): void
    {
        foreach (self::SEQUENCES as $sequence) {
            DB::statement("drop sequence if exists {$sequence}"); // migrate:fresh drops tables, not sequences
            DB::statement("create sequence {$sequence}");
        }

        Schema::create('issue_requests', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('destination_type', 20);
            $table->string('destination', 80);
            $table->date('needed_by')->nullable();
            $table->string('note', 500)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('issue_request_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->timestamps();
        });

        Schema::create('issues', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('issue_request_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('destination_type', 20);
            $table->string('destination', 80);
            $table->date('issued_date');
            $table->string('note', 500)->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('issue_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_id')->constrained()->restrictOnDelete();
            $table->foreignId('lot_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->timestamps();
        });

        Schema::create('store_returns', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('issue_line_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->date('returned_date');
            $table->string('reason', 500)->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('lot_id')->constrained()->restrictOnDelete();
            $table->foreignId('from_location_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('to_location_id')->constrained('locations')->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->date('transferred_date');
            $table->string('note', 500)->nullable();
            $table->foreignId('transferred_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->string('type', 20); // adjustment (signed) or damage (written off)
            $table->foreignId('lot_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->date('adjusted_date');
            $table->string('reason', 500);
            $table->string('status', 20)->default('submitted')->index();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('store_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('lot_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->date('received_date');
            $table->string('source', 80); // the section that handed it in
            $table->string('note', 500)->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['store_receipts', 'adjustments', 'stock_transfers', 'store_returns', 'issue_lines', 'issues', 'issue_request_lines', 'issue_requests'] as $table) {
            Schema::dropIfExists($table);
        }

        foreach (self::SEQUENCES as $sequence) {
            DB::statement("drop sequence if exists {$sequence}");
        }
    }
};
