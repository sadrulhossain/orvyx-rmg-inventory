<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // `amount` is in minor units of this currency.
        Schema::table('buyer_invoices', fn (Blueprint $table) => $table->string('currency', 3)->default('BDT'));
    }

    public function down(): void
    {
        Schema::table('buyer_invoices', fn (Blueprint $table) => $table->dropColumn('currency'));
    }
};
