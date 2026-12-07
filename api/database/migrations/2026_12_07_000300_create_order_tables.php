<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Styles with bills of materials, orders with their breakdown, and each order's plan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('styles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40);
            $table->string('name', 160);
            $table->foreignId('buyer_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('description', 500)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('style_bom_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('style_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            // Empty means the line applies to every garment colour or size.
            $table->foreignId('colour_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('size_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('consumption', 18, 4);
            $table->decimal('wastage_percent', 5, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40);
            $table->foreignId('buyer_id')->constrained()->restrictOnDelete();
            $table->foreignId('style_id')->constrained()->restrictOnDelete();
            $table->string('buyer_reference', 80)->nullable();
            $table->date('order_date');
            $table->date('ship_date')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->string('packing_method', 40)->nullable();
            $table->unsignedInteger('pieces_per_carton')->nullable();
            $table->string('packing_notes', 500)->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('certification_order', function (Blueprint $table) {
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('certification_id')->constrained()->restrictOnDelete();
            $table->primary(['order_id', 'certification_id']);
        });

        Schema::create('order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('colour_id')->constrained()->restrictOnDelete();
            $table->foreignId('size_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['order_id', 'colour_id', 'size_id']);
        });

        Schema::create('order_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->date('materials_due')->nullable();
            $table->date('production_start')->nullable();
            $table->date('production_end')->nullable();
            $table->timestamps();
        });

        Schema::create('plan_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->foreignId('colour_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('size_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('consumption', 18, 4);
            $table->decimal('wastage_percent', 5, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->foreignId('colour_id')->constrained()->restrictOnDelete();
            $table->foreignId('size_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('shade_lot', 40)->nullable();
            $table->timestamps();
            $table->unique(['order_plan_id', 'number']);
        });

        DB::statement('create unique index styles_code_ci_unique on styles (lower(code))');
        DB::statement('create unique index orders_number_ci_unique on orders (lower(number))');
        DB::statement('create unique index style_bom_lines_line_unique on style_bom_lines (style_id, material_id, coalesce(colour_id, 0), coalesce(size_id, 0))');
        DB::statement('create unique index plan_materials_line_unique on plan_materials (order_plan_id, material_id, coalesce(colour_id, 0), coalesce(size_id, 0))');
    }

    public function down(): void
    {
        foreach (['batches', 'plan_materials', 'order_plans', 'order_lines', 'certification_order', 'orders', 'style_bom_lines', 'styles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
