<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Shared store computers and staff PINs, and database guards that keep the payments register append-only. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_station')->default(false);
        });

        Schema::create('station_pins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('pin_hash');
            $table->unsignedSmallInteger('failed_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamps();
        });

        DB::unprepared(<<<'SQL'
            create or replace function payments_register_guard() returns trigger language plpgsql as $$
            begin
                raise exception '% is append-only', tg_table_name;
            end;
            $$;
        SQL);
        DB::unprepared('create trigger payments_no_delete before delete on payments for each row execute function payments_register_guard()');
        DB::unprepared('create trigger payment_allocations_no_change before update or delete on payment_allocations for each row execute function payments_register_guard()');
    }

    public function down(): void
    {
        DB::unprepared('drop trigger if exists payments_no_delete on payments');
        DB::unprepared('drop trigger if exists payment_allocations_no_change on payment_allocations');
        DB::unprepared('drop function if exists payments_register_guard()');
        Schema::dropIfExists('station_pins');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_station'));
    }
};
