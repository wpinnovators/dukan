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
        Schema::create('home_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10)->index()->comment('items | cash');
            $table->string('requested_by', 100)->comment('Family member who asked for it');
            $table->date('expense_date')->index();
            $table->decimal('total', 12, 2);
            $table->string('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('home_expense_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('home_expense_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity_pieces');
            $table->decimal('unit_price', 12, 2)->comment('Sale price per piece at the time');
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('home_expense_items');
        Schema::dropIfExists('home_expenses');
    }
};
