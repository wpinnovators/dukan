<?php

namespace Database\Seeders;

use App\Actions\Inventory\RecordStockMovement;
use App\Enums\StockMovementType;
use App\Models\Booker;
use App\Models\Brand;
use App\Models\Category;
use App\Models\KhataAccount;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample brands, bookers, suppliers, products with opening stock and khata customers,
 * for trying the system out. Run with: ddev artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    /**
     * brand => [booker visit days, products: [name, category, unit, pieces/unit, cost/unit, price/piece, reorder level, opening units]]
     *
     * @var array<string, array{days: list<int>, products: list<array{0: string, 1: string, 2: string, 3: int, 4: int, 5: int, 6: int, 7: int}>}>
     */
    private const CATALOG = [
        'Hilal Foods' => ['days' => [1, 4], 'products' => [
            ['Candyland Toffee', 'Confectionery', 'Box (Dabba)', 50, 400, 10, 2, 3],
            ['Hilal Bubble Gum', 'Confectionery', 'Box (Dabba)', 100, 450, 5, 1, 2],
        ]],
        'English Biscuit Manufacturers' => ['days' => [2], 'products' => [
            ['Sooper Cookies (half roll)', 'Biscuits', 'Carton', 24, 1100, 50, 2, 4],
            ['Peanut Pik', 'Biscuits', 'Carton', 24, 900, 40, 1, 2],
        ]],
        'Unilever' => ['days' => [3], 'products' => [
            ['Lipton Yellow Label 95g', 'Tea', 'Carton', 12, 3000, 270, 1, 2],
            ['Surf Excel 500g', 'Detergents', 'Carton', 24, 7200, 330, 1, 1],
        ]],
        'Dalda Foods' => ['days' => [6], 'products' => [
            ['Dalda Cooking Oil 1L', 'Cooking oil & ghee', 'Carton', 12, 6300, 560, 1, 3],
        ]],
        'Shan Foods' => ['days' => [3], 'products' => [
            ['Shan Biryani Masala', 'Spices', 'Box (Dabba)', 12, 1400, 130, 1, 2],
        ]],
        'Local Chakki' => ['days' => [0], 'products' => [
            ['Flour (Atta) 10kg', 'Flour & grains', 'Bag', 1, 1150, 1250, 4, 10],
        ]],
    ];

    public function run(): void
    {
        $this->call([RolesAndPermissionsSeeder::class, UnitSeeder::class]);

        $admin = User::role('administrator')->first() ?? User::factory()->administrator()->create(['name' => 'Demo Admin']);
        $record = app(RecordStockMovement::class);

        foreach (self::CATALOG as $brandName => $data) {
            $brand = Brand::firstOrCreate(['name' => $brandName], ['company' => $brandName]);

            $booker = Booker::firstOrCreate(
                ['name' => "{$brandName} Booker"],
                ['phone' => fake()->numerify('03#########'), 'visit_days' => $data['days']],
            );
            $booker->brands()->syncWithoutDetaching([$brand->id]);

            $supplier = Supplier::firstOrCreate(
                ['name' => "{$brandName} Supplier"],
                ['phone' => fake()->numerify('03#########')],
            );
            $supplier->brands()->syncWithoutDetaching([$brand->id]);

            foreach ($data['products'] as [$name, $category, $unit, $perUnit, $cost, $price, $reorder, $opening]) {
                $product = Product::firstOrCreate(['name' => $name], [
                    'brand_id' => $brand->id,
                    'category_id' => Category::firstOrCreate(['name' => $category])->id,
                    'unit_id' => Unit::firstOrCreate(['name' => $unit])->id,
                    'pieces_per_unit' => $perUnit,
                    'cost_price' => $cost,
                    'sale_price' => $price,
                    'reorder_level_units' => $reorder,
                ]);

                if ($product->wasRecentlyCreated) {
                    $record->handle($product, StockMovementType::Opening, $opening * $perUnit, $admin, 'Demo opening stock');
                }
            }
        }

        foreach ([['Bilal', 'Khan', 5, 15000, 3200], ['Usman', 'Ali', 10, 10000, 11500], ['Hamza', 'Iqbal', 25, 0, 800]] as [$first, $last, $day, $limit, $owed]) {
            $account = KhataAccount::firstOrCreate(
                ['first_name' => $first, 'last_name' => $last],
                ['phone' => fake()->unique()->numerify('03#########'), 'payment_day' => $day, 'monthly_limit' => $limit, 'address' => 'Main Bazaar'],
            );

            if ($account->wasRecentlyCreated) {
                $account->entries()->create(['type' => 'credit', 'amount' => $owed, 'note' => 'Monthly rashan', 'entry_date' => now()->subDays(6)->toDateString(), 'user_id' => $admin->id]);
            }
        }

        $this->command?->info('Demo data ready: '.Product::count().' products, '.Brand::count().' brands, '.KhataAccount::count().' khata accounts.');
    }
}
