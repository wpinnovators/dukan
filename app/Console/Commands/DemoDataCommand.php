<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\ShopDataReset;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;

/**
 * Load realistic demo data so the app can be tried out, or clear all shop data before going live.
 */
class DemoDataCommand extends Command
{
    protected $signature = 'dukan:demo-data
        {--reset : Delete all shop data, then load fresh demo data}
        {--clear : Delete all shop data and load nothing (use before going live)}
        {--force : Do not ask for confirmation (needed in production)}';

    protected $description = 'Load demo data (once), or reset/clear all shop data. Staff accounts are always kept.';

    public function handle(): int
    {
        if ($this->option('reset') || $this->option('clear')) {
            if (! $this->confirmWipe()) {
                $this->warn('Nothing was changed.');

                return self::FAILURE;
            }

            ShopDataReset::clear();
            $this->info('All shop data deleted (brands, products, stock, orders, khata, cash, home expenses and their images). Staff accounts were kept.');

            if ($this->option('clear')) {
                return self::SUCCESS;
            }
        }

        if (Setting::query()->whereKey(DemoSeeder::MARKER)->exists()) {
            $this->info('Demo data is already loaded. Use --reset to start over.');

            return self::SUCCESS;
        }

        if (User::role(Role::Administrator->value)->doesntExist() && app()->isProduction()) {
            $this->warn('No administrator account yet — create staff first (php artisan db:seed --class=ShopStaffSeeder --force), then run this again.');

            return self::SUCCESS;
        }

        $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);

        return self::SUCCESS;
    }

    private function confirmWipe(): bool
    {
        if ($this->option('force')) {
            return true;
        }

        if (app()->isProduction()) {
            $this->error('This deletes all shop data. In production, add --force to confirm.');

            return false;
        }

        return $this->confirm('This deletes ALL brands, products, stock, orders, khata, cash and home expense records (staff accounts are kept). Continue?');
    }
}
