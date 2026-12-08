<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The payments register: methods, buyer invoices, payments and their allocation to invoices. Money is integer paisa. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('drop sequence if exists payment_numbers'); // migrate:fresh drops tables, not sequences
        DB::statement('create sequence payment_numbers');

        Schema::table('invoices', function (Blueprint $table) {
            $table->date('due_date')->nullable();
            $table->timestamp('overdue_notified_at')->nullable();
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('name', 80);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('buyer_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('number', 60);
            $table->date('invoice_date');
            $table->date('due_date')->nullable();
            $table->unsignedBigInteger('amount');
            $table->timestamp('overdue_notified_at')->nullable();
            $table->timestamps();
        });
        DB::statement('create unique index buyer_invoices_number_unique on buyer_invoices (lower(number))');

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->string('direction', 20)->index();
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('buyer_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('payment_method_id')->constrained()->restrictOnDelete();
            $table->date('payment_date')->index();
            $table->string('transaction_number', 80)->nullable();
            $table->bigInteger('amount'); // negative on a reversal
            $table->string('note', 500)->nullable();
            $table->foreignId('reverses_id')->nullable()->unique()->constrained('payments')->restrictOnDelete();
            $table->string('status', 20)->default('submitted')->index();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
        DB::statement('alter table payments add constraint payments_one_party check ((supplier_id is null) <> (buyer_id is null))');

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('buyer_invoice_id')->nullable()->constrained()->restrictOnDelete();
            $table->bigInteger('amount'); // negative on a reversal
            $table->timestamps();
        });
        DB::statement('alter table payment_allocations add constraint payment_allocations_one_invoice check ((invoice_id is null) <> (buyer_invoice_id is null))');
    }

    public function down(): void
    {
        foreach (['payment_allocations', 'payments', 'buyer_invoices', 'payment_methods'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn(['due_date', 'overdue_notified_at']));
        DB::statement('drop sequence if exists payment_numbers');
    }
};
