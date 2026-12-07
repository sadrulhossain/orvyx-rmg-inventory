<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Master data. A referenced record cannot be deleted (restrict). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12);
            $table->string('name', 60);
            $table->timestamps();
        });

        Schema::create('unit_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_unit_id')->constrained('units')->restrictOnDelete();
            $table->foreignId('to_unit_id')->constrained('units')->restrictOnDelete();
            $table->decimal('factor', 18, 6);
            $table->timestamps();
            $table->unique(['from_unit_id', 'to_unit_id']);
        });

        Schema::create('material_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('division', 40);
            $table->timestamps();
        });

        Schema::create('colours', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('code', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('sizes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('certifications', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('name', 80);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40);
            $table->string('name', 160);
            $table->foreignId('material_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('colour_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('size_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('description', 500)->nullable();
            $table->decimal('reorder_level', 18, 4)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('buyers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30);
            $table->string('name', 160);
            $table->string('country', 80)->nullable();
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('address', 500)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30);
            $table->string('name', 160);
            $table->string('country', 80)->nullable();
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('address', 500)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('supplier_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->string('quality', 120)->nullable();
            $table->foreignId('certification_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();
        });

        // Codes and names are unique whatever their letter case.
        foreach (['units' => ['code', 'name'], 'material_categories' => ['name'], 'colours' => ['name'], 'sizes' => ['name'], 'certifications' => ['name'], 'materials' => ['code'], 'buyers' => ['code'], 'suppliers' => ['code']] as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement("create unique index {$table}_{$column}_ci_unique on {$table} (lower({$column}))");
            }
        }

        DB::statement("create unique index supplier_materials_line_unique on supplier_materials (supplier_id, material_id, lower(coalesce(quality, '')), coalesce(certification_id, 0))");
    }

    public function down(): void
    {
        foreach (['supplier_materials', 'suppliers', 'buyers', 'materials', 'certifications', 'sizes', 'colours', 'material_categories', 'unit_conversions', 'units'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
