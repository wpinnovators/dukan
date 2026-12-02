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
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value');
            $table->timestamps();
        });

        Schema::create('cash_closings', function (Blueprint $table) {
            $table->id();
            $table->date('closing_date')->unique();
            $table->decimal('opening_float', 12, 2)->default(0)->comment("Previous day's cash kept in the shop");
            $table->decimal('coins_amount', 12, 2)->default(0);
            $table->decimal('counted_total', 12, 2);
            $table->decimal('khata_cash_received', 12, 2)->default(0);
            $table->decimal('gross_sales', 12, 2);
            $table->decimal('kept_in_shop', 12, 2)->default(0)->comment('Change left in the drawer for tomorrow');
            $table->decimal('taken_home', 12, 2)->default(0);
            $table->string('note')->nullable();
            $table->string('status', 20)->index();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cash_closing_denominations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_closing_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('denomination');
            $table->unsignedInteger('count');

            $table->unique(['cash_closing_id', 'denomination']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_closing_denominations');
        Schema::dropIfExists('cash_closings');
        Schema::dropIfExists('settings');
    }
};
