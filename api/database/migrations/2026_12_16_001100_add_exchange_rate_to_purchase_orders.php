<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // BDT paisa for one paisa of the order's currency; used when goods are received, so stock stays in BDT.
        Schema::table('purchase_orders', fn (Blueprint $table) => $table->decimal('exchange_rate', 18, 6)->default(1));
    }

    public function down(): void
    {
        Schema::table('purchase_orders', fn (Blueprint $table) => $table->dropColumn('exchange_rate'));
    }
};
