<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // `amount` and the allocations are in this currency; the rate is BDT for one unit of it on the payment date.
        Schema::table('payments', function (Blueprint $table) {
            $table->string('currency', 3)->default('BDT');
            $table->decimal('exchange_rate', 18, 6)->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn(['currency', 'exchange_rate']));
    }
};
