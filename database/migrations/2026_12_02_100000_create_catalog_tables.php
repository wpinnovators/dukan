<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('company')->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bookers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 20)->nullable();
            $table->string('company')->nullable();
            $table->json('visit_days');
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 20)->nullable();
            $table->string('company')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('booker_brand', function (Blueprint $table) {
            $table->foreignId('booker_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->primary(['booker_id', 'brand_id']);
        });

        Schema::create('brand_supplier', function (Blueprint $table) {
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->primary(['brand_id', 'supplier_id']);
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->string('name')->index();
            $table->string('name_ur')->nullable();
            $table->string('barcode', 64)->nullable()->unique();
            $table->string('unit_barcode', 64)->nullable()->unique();
            $table->unsignedInteger('pieces_per_unit')->default(1);
            $table->decimal('cost_price', 12, 2)->default(0)->comment('Purchase price per unit (box/carton)');
            $table->decimal('sale_price', 12, 2)->default(0)->comment('Selling price per piece');
            $table->integer('stock_pieces')->default(0)->comment('Cached from stock_movements');
            $table->unsignedInteger('reorder_level_units')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
        Schema::dropIfExists('units');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('brand_supplier');
        Schema::dropIfExists('booker_brand');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('bookers');
        Schema::dropIfExists('brands');
    }
};
