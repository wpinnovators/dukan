<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes all shop data (catalog, stock, purchasing, khata, cash, home expenses) and their images.
 * Staff accounts, roles, units and shop settings are kept.
 */
final class ShopDataReset
{
    /**
     * Child tables first; foreign keys are disabled while truncating anyway.
     */
    private const TABLES = [
        'home_expense_items', 'home_expenses',
        'cash_closing_denominations', 'cash_closings',
        'khata_entries', 'khata_accounts',
        'brand_ledger_entries',
        'delivery_items', 'deliveries',
        'purchase_order_items', 'purchase_orders',
        'stock_movements', 'products',
        'booker_brand', 'brand_supplier',
        'bookers', 'suppliers', 'brands', 'categories',
    ];

    /**
     * Image folders created by HasImages ("{table}/{input}").
     */
    private const IMAGE_FOLDERS = [
        'public' => ['brands', 'bookers', 'suppliers', 'products', 'khata_accounts'],
        'local' => ['khata_accounts'],
    ];

    public static function clear(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            foreach (self::TABLES as $table) {
                DB::table($table)->truncate();
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        Setting::query()->whereKey('demo_seeded_at')->delete();
        Setting::store([]);

        foreach (self::IMAGE_FOLDERS as $disk => $folders) {
            foreach ($folders as $folder) {
                Storage::disk($disk)->deleteDirectory($folder);
            }
        }
    }
}
