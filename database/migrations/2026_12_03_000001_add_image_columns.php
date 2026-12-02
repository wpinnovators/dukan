<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Image paths. Avatars, logos and product images live on the "public" disk;
     * CNIC images live on the private "local" disk and are served through an authorized route.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path')->nullable()->after('phone');
        });

        Schema::table('brands', function (Blueprint $table) {
            $table->string('logo_path')->nullable()->after('phone');
        });

        foreach (['bookers', 'suppliers'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('avatar_path')->nullable()->after('phone');
            });
        }

        Schema::table('khata_accounts', function (Blueprint $table) {
            $table->string('avatar_path')->nullable()->after('phone');
            $table->string('cnic_front_path')->nullable()->after('avatar_path');
            $table->string('cnic_back_path')->nullable()->after('cnic_front_path');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('unit_barcode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('image_path'));
        Schema::table('khata_accounts', fn (Blueprint $table) => $table->dropColumn(['avatar_path', 'cnic_front_path', 'cnic_back_path']));
        Schema::table('suppliers', fn (Blueprint $table) => $table->dropColumn('avatar_path'));
        Schema::table('bookers', fn (Blueprint $table) => $table->dropColumn('avatar_path'));
        Schema::table('brands', fn (Blueprint $table) => $table->dropColumn('logo_path'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('avatar_path'));
    }
};
