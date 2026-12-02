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
        Schema::create('khata_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('phone', 20)->unique();
            $table->string('address')->nullable();
            $table->decimal('monthly_limit', 12, 2)->default(0)->comment('0 = no limit');
            $table->unsignedTinyInteger('payment_day')->comment('Day of month the customer pays (1-31)');
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('khata_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('khata_account_id')->constrained()->restrictOnDelete();
            $table->string('type', 20)->index();
            $table->decimal('amount', 12, 2)->comment('Credits/payments positive; adjustments signed');
            $table->string('payment_method', 20)->nullable();
            $table->string('note')->nullable();
            $table->date('entry_date')->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['khata_account_id', 'entry_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('khata_entries');
        Schema::dropIfExists('khata_accounts');
    }
};
