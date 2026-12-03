<?php

namespace Database\Seeders;

use App\Actions\Cash\SubmitCashClosing;
use App\Actions\Home\RecordHomeExpense;
use App\Actions\Inventory\RecordStockMovement;
use App\Actions\Khata\RecordKhataEntry;
use App\Actions\Purchasing\ReceiveDelivery;
use App\Actions\Purchasing\RecordBrandLedgerEntry;
use App\Actions\Purchasing\SavePurchaseOrder;
use App\Enums\CashClosingStatus;
use App\Enums\KhataEntryType;
use App\Enums\LedgerEntryType;
use App\Enums\PaymentMethod;
use App\Enums\PurchaseOrderStatus;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Booker;
use App\Models\Brand;
use App\Models\CashClosing;
use App\Models\Category;
use App\Models\KhataAccount;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Realistic demo data covering every feature, dated relative to today so it always looks current:
 * catalog, five weeks of stock history, purchase orders in every state, deliveries and payables,
 * khata customers in every situation, daily cash counts and home expenses.
 *
 * All records go through the app's own actions, so stock, bills and balances add up.
 * Runs once (guarded by the "demo_seeded_at" setting). Staff accounts must exist (ShopStaffSeeder).
 *
 * Run with: php artisan dukan:demo-data   (or --reset to start over)
 */
class DemoSeeder extends Seeder
{
    public const MARKER = 'demo_seeded_at';

    /** Days of history (opening stock is recorded this many days ago). */
    private const HISTORY_DAYS = 35;

    /**
     * brand => company, booker [name, visit days (0 = Sunday)], supplier, active flag, products.
     * Product: [name, urdu, category, unit, pieces per unit, cost per unit, price per piece, reorder level, units used per day, final stock: ok|low|out].
     *
     * @var array<string, array<string, mixed>>
     */
    private const CATALOG = [
        'Hilal Foods' => ['company' => 'Hilal Foods (Pvt) Ltd', 'booker' => ['Imran Ali', [1, 4]], 'supplier' => 'Hilal Distribution — Rashid', 'active' => true, 'products' => [
            ['Candyland Toffee', 'کینڈی لینڈ ٹافی', 'Confectionery', 'Box (Dabba)', 50, 400, 10, 2, 0.6, 'ok'],
            ['Hilal Bubble Gum', 'ہلال ببل گم', 'Confectionery', 'Box (Dabba)', 100, 450, 5, 2, 0.3, 'low'],
            ['Jelly Beans Pack', 'جیلی بینز', 'Confectionery', 'Box (Dabba)', 24, 480, 25, 1, 0.25, 'ok'],
            ['Fruit Lollipop', 'لولی پاپ', 'Confectionery', 'Box (Dabba)', 50, 420, 10, 1, 0.2, 'ok'],
        ]],
        'English Biscuit Manufacturers' => ['company' => 'EBM', 'booker' => ['Kamran Shah', [2]], 'supplier' => 'EBM Distribution — Saleem', 'active' => true, 'products' => [
            ['Sooper Cookies (half roll)', 'سوپر بسکٹ', 'Biscuits', 'Carton', 24, 1100, 50, 2, 0.5, 'ok'],
            ['Peanut Pik', 'پینٹ پک', 'Biscuits', 'Carton', 24, 900, 40, 1, 0.3, 'out'],
            ['Rio Strawberry', 'ریو اسٹرابیری', 'Biscuits', 'Carton', 24, 650, 30, 2, 0.35, 'low'],
            ['Click Chocolate', 'کلک چاکلیٹ', 'Biscuits', 'Carton', 24, 650, 30, 1, 0.2, 'ok'],
        ]],
        'Unilever' => ['company' => 'Unilever Pakistan', 'booker' => ['Asif Javed', [3]], 'supplier' => 'Unilever Distribution — Arshad', 'active' => true, 'products' => [
            ['Lipton Yellow Label 95g', 'لپٹن چائے', 'Tea', 'Carton', 12, 3000, 270, 1, 0.15, 'ok'],
            ['Surf Excel 500g', 'سرف ایکسل', 'Detergents & cleaning', 'Carton', 24, 7200, 330, 1, 0.1, 'out'],
            ['Lifebuoy Soap', 'لائف بوائے صابن', 'Personal care', 'Carton', 72, 7900, 120, 1, 0.08, 'ok'],
            ['Knorr Noodles', 'نور نوڈلز', 'Snacks', 'Carton', 48, 2300, 55, 1, 0.3, 'ok'],
        ]],
        'Nestlé' => ['company' => 'Nestlé Pakistan', 'booker' => ['Waqas Ahmed', [6]], 'supplier' => 'Nestlé Distribution — Bilal', 'active' => true, 'products' => [
            ['Nestlé Milkpak 1L', 'ملک پیک', 'Dairy', 'Carton', 12, 3300, 300, 2, 0.4, 'low'],
            ['Nestlé Pure Life 1.5L', 'نیسلے پانی', 'Beverages', 'Carton', 6, 480, 90, 2, 0.5, 'ok'],
            ['Nescafé Sachet', 'نیسکیفے', 'Beverages', 'Box (Dabba)', 24, 960, 45, 1, 0.1, 'ok'],
        ]],
        'Dalda Foods' => ['company' => 'Dalda Foods Ltd', 'booker' => ['Sajid Mehmood', [6]], 'supplier' => 'Dalda Distribution — Akram', 'active' => true, 'products' => [
            ['Dalda Cooking Oil 1L', 'ڈالڈا تیل', 'Cooking oil & ghee', 'Carton', 12, 6300, 560, 1, 0.12, 'ok'],
            ['Dalda Banaspati 1kg', 'ڈالڈا گھی', 'Cooking oil & ghee', 'Carton', 12, 6000, 530, 1, 0.08, 'ok'],
        ]],
        'Shan Foods' => ['company' => 'Shan Foods', 'booker' => ['Tahir Abbas', [3]], 'supplier' => 'Rehman Traders', 'active' => true, 'products' => [
            ['Shan Biryani Masala', 'شان بریانی مصالحہ', 'Spices', 'Box (Dabba)', 12, 1400, 130, 1, 0.12, 'ok'],
            ['Shan Karahi Masala', 'شان کڑاہی مصالحہ', 'Spices', 'Box (Dabba)', 12, 1400, 130, 1, 0.1, 'ok'],
        ]],
        'National Foods' => ['company' => 'National Foods Ltd', 'booker' => ['Tahir Abbas', [3]], 'supplier' => 'Rehman Traders', 'active' => true, 'products' => [
            ['National Salt 800g', 'نیشنل نمک', 'Spices', 'Carton', 24, 1700, 80, 1, 0.15, 'ok'],
            ['National Ketchup 800g', 'نیشنل کیچپ', 'Snacks', 'Carton', 12, 3200, 290, 1, 0.06, 'ok'],
        ]],
        'Local Chakki' => ['company' => 'Madina Flour Mills', 'booker' => ['Haji Rafiq', [0]], 'supplier' => 'Madina Flour Mills — Driver', 'active' => true, 'products' => [
            ['Flour (Atta) 10kg', 'آٹا 10 کلو', 'Flour & grains', 'Bag', 1, 1150, 1250, 4, 1.2, 'low'],
            ['Flour (Atta) 20kg', 'آٹا 20 کلو', 'Flour & grains', 'Bag', 1, 2250, 2400, 2, 0.4, 'ok'],
        ]],
        'Al-Madina Traders' => ['company' => 'Al-Madina Traders', 'booker' => ['Nadeem Akhtar', [1, 5]], 'supplier' => 'Al-Madina Traders — Loader', 'active' => true, 'products' => [
            ['Basmati Rice 5kg', 'باسمتی چاول', 'Flour & grains', 'Bag', 1, 1900, 2050, 2, 0.3, 'ok'],
            ['Sugar 10kg', 'چینی 10 کلو', 'Flour & grains', 'Bag', 1, 1450, 1550, 2, 0.5, 'ok'],
            ['Daal Chana 1kg', 'دال چنا', 'Flour & grains', 'Packet', 10, 2800, 300, 1, 0.15, 'ok'],
        ]],
        'Coca-Cola' => ['company' => 'Coca-Cola Icecek Pakistan', 'booker' => ['Faisal Iqbal', [2, 5]], 'supplier' => 'Coke Distribution — Javed', 'active' => true, 'products' => [
            ['Coca-Cola 1.5L', 'کوکا کولا', 'Beverages', 'Carton', 6, 1200, 230, 2, 0.6, 'ok'],
            ['Sprite 500ml', 'سپرائٹ', 'Beverages', 'Carton', 12, 1150, 110, 1, 0.4, 'ok'],
        ]],
        'PepsiCo' => ['company' => 'PepsiCo Pakistan', 'booker' => ['Zubair Khan', [4]], 'supplier' => 'PepsiCo Distribution — Naeem', 'active' => true, 'products' => [
            ["Lay's Masala", 'لیز مصالحہ', 'Snacks', 'Box (Dabba)', 24, 480, 30, 1, 0.5, 'ok'],
            ['Kurkure', 'کرکرے', 'Snacks', 'Box (Dabba)', 24, 480, 30, 1, 0.4, 'ok'],
        ]],
        'Colgate-Palmolive' => ['company' => 'Colgate-Palmolive Pakistan', 'booker' => null, 'supplier' => 'Colgate Wholesale — Tariq', 'active' => true, 'products' => [
            ['Colgate Toothpaste 100g', 'کولگیٹ ٹوتھ پیسٹ', 'Personal care', 'Carton', 48, 9600, 230, 1, 0.05, 'ok'],
            ['Palmolive Soap', 'پامولیو صابن', 'Personal care', 'Carton', 72, 7500, 115, 1, 0.06, 'ok'],
        ]],
        'Old Candy Co' => ['company' => 'Discontinued supplier', 'booker' => null, 'supplier' => 'Old Candy Co', 'active' => false, 'products' => [
            ['Mango Candy (discontinued)', 'آم کینڈی', 'Confectionery', 'Box (Dabba)', 50, 350, 5, 0, 0.0, 'ok'],
        ]],
    ];

    private CarbonImmutable $today;

    private User $admin;

    /** @var Collection<int, User> */
    private Collection $staff;

    /** @var array<string, array{product: Product, usage: float, state: string, brand: string}> */
    private array $products = [];

    /** @var array<string, Booker> brand name => booker */
    private array $bookers = [];

    /** @var array<string, Supplier> brand name => supplier */
    private array $suppliers = [];

    public function run(): void
    {
        if (Setting::query()->whereKey(self::MARKER)->exists()) {
            $this->command?->info('Demo data already exists — skipped. Use "php artisan dukan:demo-data --reset" to start over.');

            return;
        }

        $this->call([RolesAndPermissionsSeeder::class, UnitSeeder::class]);

        if (User::role(Role::Administrator->value)->doesntExist()) {
            $this->call(ShopStaffSeeder::class);
        }

        $this->today = CarbonImmutable::today();
        $this->admin = User::role(Role::Administrator->value)->orderBy('id')->firstOrFail();
        $this->staff = User::role(Role::Salesman->value)->orderBy('id')->get();

        if ($this->staff->isEmpty()) {
            $this->staff = collect([$this->admin]);
        }

        mt_srand(20261203);

        DB::transaction(function () {
            $this->seedCatalog();
            $this->seedOpeningStock();
            $this->seedBoxesOpened();
            $this->seedHomeExpenses();
            $this->seedPurchasing();
            $this->seedPayables();
            $this->seedKhata();
            $this->seedCashClosings();

            if (! Setting::query()->whereKey('opening_savings')->exists()) {
                Setting::store(['opening_savings' => 80000]);
            }

            Setting::store([self::MARKER => now()->toIso8601String()]);
        });

        $this->command?->info(sprintf(
            'Demo data ready: %d brands, %d products, %d purchase orders, %d khata customers, %d cash counts, %d home expenses.',
            Brand::count(),
            Product::count(),
            PurchaseOrder::count(),
            KhataAccount::count(),
            CashClosing::count(),
            DB::table('home_expenses')->count(),
        ));
    }

    // ------------------------------------------------------------------ catalog

    private function seedCatalog(): void
    {
        $index = 0;

        foreach (self::CATALOG as $brandName => $data) {
            $brand = Brand::firstOrCreate(['name' => $brandName], [
                'company' => $data['company'],
                'phone' => $this->phone(),
                'is_active' => $data['active'],
            ]);

            $supplier = Supplier::firstOrCreate(['name' => $data['supplier']], ['phone' => $this->phone(), 'company' => $data['company']]);
            $supplier->brands()->syncWithoutDetaching([$brand->id]);
            $this->suppliers[$brandName] = $supplier;

            if ($data['booker']) {
                [$bookerName, $days] = $data['booker'];
                $booker = Booker::firstOrCreate(['name' => $bookerName], [
                    'phone' => $this->phone(),
                    'company' => $data['company'],
                    'visit_days' => $days,
                ]);
                $booker->brands()->syncWithoutDetaching([$brand->id]);
                $this->bookers[$brandName] = $booker;
            }

            foreach ($data['products'] as [$name, $urdu, $category, $unit, $perUnit, $cost, $price, $reorder, $usage, $state]) {
                $index++;
                $product = Product::firstOrCreate(['name' => $name], [
                    'brand_id' => $brand->id,
                    'category_id' => Category::firstOrCreate(['name' => $category])->id,
                    'unit_id' => Unit::firstOrCreate(['name' => $unit])->id,
                    'name_ur' => $urdu,
                    'barcode' => '8961'.str_pad((string) $index, 9, '0', STR_PAD_LEFT),
                    'unit_barcode' => $perUnit > 1 ? '8962'.str_pad((string) $index, 9, '0', STR_PAD_LEFT) : null,
                    'pieces_per_unit' => $perUnit,
                    'cost_price' => $cost,
                    'sale_price' => $price,
                    'reorder_level_units' => $reorder,
                    'is_active' => $data['active'],
                ]);

                $this->products[$name] = ['product' => $product, 'usage' => $usage, 'state' => $state, 'brand' => $brandName];
            }
        }

        // Two bookers always visit "today", so the "What to order" list has something to show.
        foreach (['Hilal Foods', 'Coca-Cola'] as $brandName) {
            $booker = $this->bookers[$brandName];
            $booker->update(['visit_days' => collect($booker->visit_days)->push($this->today->dayOfWeek)->unique()->sort()->values()->all()]);
        }
    }

    // ------------------------------------------------------------------ stock

    private function seedOpeningStock(): void
    {
        $date = $this->today->subDays(self::HISTORY_DAYS)->setTime(9, 0);

        foreach ($this->products as $item) {
            $product = $item['product'];

            if ($product->stockMovements()->exists()) {
                continue;
            }

            $units = max(2, (int) ceil($item['usage'] * 5) + $product->reorder_level_units);
            app(RecordStockMovement::class)->handle($product, StockMovementType::Opening, $units * $product->pieces_per_unit, $this->admin, 'Opening stock count', occurredAt: $date);
        }
    }

    /**
     * Boxes opened for sale every day for the last 30 days, at the products' usual rates.
     */
    private function seedBoxesOpened(): void
    {
        for ($daysAgo = 30; $daysAgo >= 0; $daysAgo--) {
            $day = $this->today->subDays($daysAgo);
            $latestHour = $daysAgo === 0 ? min(21, (int) now()->format('G')) : 21;

            if ($latestHour < 9) {
                continue;
            }

            foreach ($this->products as $item) {
                $product = $item['product'];

                if (! $product->is_active || $item['usage'] <= 0) {
                    continue;
                }

                $boxes = (int) floor($item['usage']) + ($this->chance($item['usage'] - floor($item['usage'])) ? 1 : 0);

                for ($i = 0; $i < $boxes; $i++) {
                    app(RecordStockMovement::class)->handle(
                        $product,
                        StockMovementType::BoxOpened,
                        -$product->pieces_per_unit,
                        $this->staff->random(),
                        occurredAt: $day->setTime(mt_rand(9, $latestHour), mt_rand(0, 59)),
                    );
                }
            }
        }
    }

    // ------------------------------------------------------------------ home expenses

    private function seedHomeExpenses(): void
    {
        $record = app(RecordHomeExpense::class);
        $people = ['Ejaz ul Haq', 'Mairaj ul Haq', 'Ghar (family)'];
        $baskets = [
            [['Flour (Atta) 20kg', 1, 'unit'], ['Dalda Cooking Oil 1L', 3, 'piece'], ['Sugar 10kg', 1, 'unit']],
            [['Basmati Rice 5kg', 1, 'unit'], ['Nestlé Milkpak 1L', 6, 'piece'], ['Lipton Yellow Label 95g', 2, 'piece']],
            [['Shan Biryani Masala', 2, 'piece'], ['National Salt 800g', 2, 'piece'], ['Daal Chana 1kg', 2, 'piece']],
            [['Surf Excel 500g', 2, 'piece'], ['Lifebuoy Soap', 4, 'piece'], ['Colgate Toothpaste 100g', 2, 'piece']],
            [['Flour (Atta) 10kg', 2, 'unit'], ['Dalda Banaspati 1kg', 2, 'piece'], ['Nestlé Milkpak 1L', 6, 'piece']],
            [['Coca-Cola 1.5L', 4, 'piece'], ["Lay's Masala", 6, 'piece'], ['Candyland Toffee', 20, 'piece']],
        ];

        // Last month: over the allowance. This month: partly used.
        foreach ([$this->today->subMonthNoOverflow()->startOfMonth(), $this->today->startOfMonth()] as $monthIndex => $month) {
            $isLastMonth = $monthIndex === 0;
            $itemsTotal = 0.0;

            foreach ([2, 6, 11, 16, 21, 26] as $i => $day) {
                $date = $month->setDay(min($day, $month->daysInMonth));

                if ($date->greaterThan($this->today)) {
                    continue;
                }

                $items = collect($baskets[$i])->map(fn (array $line) => [
                    'product_id' => $this->products[$line[0]]['product']->id,
                    'quantity' => $isLastMonth ? $line[1] * 2 : $line[1],
                    'unit' => $line[2],
                ])->values()->all();

                $expense = $record->items($people[$i % 3], $items, $this->staff->random(), $date->toDateString(), $isLastMonth ? 'Monthly home rashan' : null);
                $itemsTotal += (float) $expense->total;
            }

            $cash = $isLastMonth
                ? [[5, 'School fees'], [14, 'Electricity bill'], [24, 'Vegetables and meat']]
                : [[4, 'Vegetables and fruit'], [13, 'Medicine']];
            $cashTarget = $isLastMonth ? max(30000, 106000 - $itemsTotal) : 18000;

            foreach ($cash as [$day, $note]) {
                $date = $month->setDay(min($day, $month->daysInMonth));

                if ($date->greaterThan($this->today)) {
                    continue;
                }

                $record->cash($people[$day % 2], round($cashTarget / count($cash), -2), $this->admin, $date->toDateString(), $note);
            }
        }
    }

    // ------------------------------------------------------------------ purchasing

    /**
     * Weekly booker orders and next-day deliveries over the last five weeks, sized so every
     * product ends at its planned stock (healthy, low or out). Plus the special cases:
     * a partly received order, an order still waiting, a cancelled order and a delivery without an order.
     */
    private function seedPurchasing(): void
    {
        $needed = $this->unitsNeededPerProduct();

        foreach ($this->bookers as $brandName => $booker) {
            if (collect($this->products)->where('brand', $brandName)->isEmpty()) {
                continue;
            }

            $visits = $this->pastVisits($booker);

            if ($visits === []) {
                continue;
            }

            // Split each product's units across the booker's visits; "out" products stop arriving after the first half.
            $plan = [];

            foreach (collect($this->products)->where('brand', $brandName) as $name => $item) {
                $units = $needed[$name] ?? 0;
                $slots = $item['state'] === 'out' ? array_slice($visits, 0, max(1, intdiv(count($visits), 2))) : $visits;

                foreach ($this->split($units, count($slots)) as $i => $qty) {
                    if ($qty > 0) {
                        $plan[$slots[$i]->toDateString()][$name] = $qty;
                    }
                }
            }

            $lastVisit = end($visits)->toDateString();

            foreach ($plan as $date => $lines) {
                $partial = $brandName === 'English Biscuit Manufacturers' && $date === $lastVisit;
                $this->orderAndDeliver($brandName, $booker, CarbonImmutable::parse($date), $lines, $partial);
            }
        }

        // Delivery without an order (brand with no booker).
        $colgate = collect($this->products)->where('brand', 'Colgate-Palmolive');
        $lines = $colgate->mapWithKeys(fn ($item, $name) => [$name => max(0, $needed[$name] ?? 0)])->filter()->all();

        if ($lines !== []) {
            $this->deliver('Colgate-Palmolive', null, $this->today->subDays(12), $lines);
        }

        // An order still waiting for delivery (placed yesterday).
        app(SavePurchaseOrder::class)->handle(new PurchaseOrder, [
            'booker_id' => $this->bookers['Nestlé']->id,
            'order_date' => $this->today->subDay()->toDateString(),
            'expected_date' => $this->today->addDays(2)->toDateString(),
            'note' => 'Booker will deliver on Saturday',
            'items' => [
                ['product_id' => $this->products['Nestlé Milkpak 1L']['product']->id, 'quantity_units' => 4],
                ['product_id' => $this->products['Nestlé Pure Life 1.5L']['product']->id, 'quantity_units' => 5],
            ],
        ], $this->staff->first());

        // A cancelled order.
        $cancelled = app(SavePurchaseOrder::class)->handle(new PurchaseOrder, [
            'booker_id' => $this->bookers['Unilever']->id,
            'order_date' => $this->today->subDays(19)->toDateString(),
            'note' => 'Cancelled — prices increased, ordered again next week',
            'items' => [
                ['product_id' => $this->products['Lifebuoy Soap']['product']->id, 'quantity_units' => 2],
                ['product_id' => $this->products['Knorr Noodles']['product']->id, 'quantity_units' => 3],
            ],
        ], $this->admin);
        $cancelled->update(['status' => PurchaseOrderStatus::Cancelled]);

        // Products planned to end "out of stock" may have a few loose pieces left: write them off.
        foreach ($this->products as $name => $item) {
            $product = $item['product']->refresh();

            if ($item['state'] === 'out' && $product->stock_pieces > 0) {
                app(RecordStockMovement::class)->handle($product, StockMovementType::Adjustment, -$product->stock_pieces, $this->admin, 'Damaged pieces written off', occurredAt: $this->today->subDays(3)->setTime(19, 0));
            }
        }

        // A return to the supplier.
        $rio = $this->products['Rio Strawberry']['product']->refresh();
        app(RecordStockMovement::class)->handle($rio, StockMovementType::Return, -$rio->pieces_per_unit, $this->admin, 'Expired carton returned to supplier', occurredAt: $this->today->subDays(9)->setTime(12, 0));
        app(RecordStockMovement::class)->handle($rio, StockMovementType::Purchase, $rio->pieces_per_unit, $this->admin, 'Replacement carton from supplier', occurredAt: $this->today->subDays(8)->setTime(12, 0));
    }

    /**
     * Whole units each product needs delivered to end at its planned stock.
     *
     * @return array<string, int>
     */
    private function unitsNeededPerProduct(): array
    {
        $needed = [];

        foreach ($this->products as $name => $item) {
            $product = $item['product']->refresh();

            if (! $product->is_active) {
                continue;
            }

            // Brands whose booker visits today are running down, so "What to order" has a real list.
            $bookerVisitsToday = isset($this->bookers[$item['brand']])
                && in_array($this->today->dayOfWeek, array_map('intval', $this->bookers[$item['brand']]->visit_days), true);

            $targetUnits = match (true) {
                $item['state'] === 'out' => 0,
                $item['state'] === 'low', $bookerVisitsToday => max(1, $product->reorder_level_units),
                default => $product->reorder_level_units + mt_rand(2, 5),
            };

            $missingPieces = $targetUnits * $product->pieces_per_unit - $product->stock_pieces;
            $needed[$name] = max(0, (int) ceil($missingPieces / $product->pieces_per_unit));
        }

        return $needed;
    }

    /**
     * @param  array<string, int>  $lines  product name => units
     */
    private function orderAndDeliver(string $brandName, Booker $booker, CarbonImmutable $orderDate, array $lines, bool $partial): void
    {
        $orderLines = collect($lines)->map(fn (int $qty, string $name) => [
            'product_id' => $this->products[$name]['product']->id,
            'quantity_units' => $qty,
        ])->values()->all();

        if ($partial) {
            $orderLines[0]['quantity_units'] += 3;
        }

        $order = app(SavePurchaseOrder::class)->handle(new PurchaseOrder, [
            'booker_id' => $booker->id,
            'order_date' => $orderDate->toDateString(),
            'expected_date' => $orderDate->addDay()->toDateString(),
            'note' => $partial ? 'Supplier was short on stock' : null,
            'items' => $orderLines,
        ], $this->staff->random());

        $deliveryDate = $orderDate->addDay()->min($this->today);
        $this->deliver($brandName, $order, $deliveryDate, $lines);
    }

    /**
     * @param  array<string, int>  $lines  product name => units
     */
    private function deliver(string $brandName, ?PurchaseOrder $order, CarbonImmutable $date, array $lines): void
    {
        app(ReceiveDelivery::class)->handle([
            'purchase_order_id' => $order?->id,
            'supplier_id' => $this->suppliers[$brandName]->id,
            'invoice_no' => 'INV-'.$date->format('md').'-'.mt_rand(100, 999),
            'received_on' => $date->toDateString(),
            'items' => collect($lines)->map(fn (int $qty, string $name) => [
                'product_id' => $this->products[$name]['product']->id,
                'quantity_units' => $qty,
                'unit_cost' => (float) $this->products[$name]['product']->cost_price,
            ])->values()->all(),
        ], $this->staff->random());
    }

    /**
     * The booker's visit dates in the history window, before today.
     *
     * @return list<CarbonImmutable>
     */
    private function pastVisits(Booker $booker): array
    {
        $visits = [];

        for ($daysAgo = self::HISTORY_DAYS - 1; $daysAgo >= 1; $daysAgo--) {
            $date = $this->today->subDays($daysAgo);

            if (in_array($date->dayOfWeek, array_map('intval', $booker->visit_days), true)) {
                $visits[] = $date;
            }
        }

        // Fewer, larger orders for bookers who visit more than once a week.
        return count($visits) > 6 ? array_values(array_filter($visits, fn ($date, $i) => $i % 2 === 0, ARRAY_FILTER_USE_BOTH)) : $visits;
    }

    // ------------------------------------------------------------------ payables

    private function seedPayables(): void
    {
        $record = app(RecordBrandLedgerEntry::class);

        foreach (Brand::query()->withBalance()->get() as $brand) {
            $billed = (float) $brand->balance;

            if ($billed <= 0) {
                continue;
            }

            $share = match ($brand->name) {
                'Hilal Foods' => 1.0,       // fully paid
                'Coca-Cola' => 0.0,         // nothing paid yet
                default => mt_rand(55, 85) / 100,
            };

            $toPay = round($billed * $share, -2);

            if ($toPay <= 0) {
                continue;
            }

            if ($brand->name === 'Hilal Foods') {
                $toPay = round($billed, 2);
            }

            $payments = $toPay >= 20000 ? 2 : 1;

            foreach ($this->split((int) round($toPay * 100), $payments) as $i => $paisa) {
                $record->handle(
                    $brand,
                    LedgerEntryType::Payment,
                    $paisa / 100,
                    $this->admin,
                    $i % 2 === 0 ? PaymentMethod::Bank : PaymentMethod::Cash,
                    $this->today->subDays($i === 0 ? 15 : 4)->toDateString(),
                    $i === 0 ? 'Payment to booker' : 'Balance payment',
                );
            }
        }

        $unilever = Brand::where('name', 'Unilever')->first();

        if ($unilever) {
            $record->handle($unilever, LedgerEntryType::Adjustment, -500, $this->admin, entryDate: $this->today->subDays(10)->toDateString(), note: 'Discount on damaged cartons');
        }
    }

    // ------------------------------------------------------------------ khata

    /**
     * Customers in every situation: due this week, overdue, over the limit, settled, no limit, inactive.
     */
    private function seedKhata(): void
    {
        $customers = [
            // [first, last, address, monthly limit, payment day offset from today, scenario]
            ['Bilal', 'Ahmed', 'House 12, Street 4, Mohalla Jinnah', 15000, 3, 'due_soon'],
            ['Farooq', 'Hussain', 'Shop 3, Main Bazaar', 6000, 1, 'due_soon'],
            ['Usman', 'Tariq', 'House 7, Gulshan Colony', 10000, -6, 'overdue'],
            ['Rizwan', 'Saeed', 'Near Jamia Masjid', 12000, -12, 'overdue'],
            ['Hamza', 'Iqbal', 'House 45, Street 9, Model Town', 5000, 12, 'over_limit'],
            ['Kashif', 'Mehmood', 'Flat 2, Al-Noor Plaza', 20000, 8, 'settled'],
            ['Naveed', 'Anjum', 'House 88, Canal Road', 0, 15, 'regular'],
            ['Shahid', 'Nawaz', 'House 3, Street 1, Iqbal Town', 8000, 20, 'regular'],
            ['Imran', 'Butt', 'Butt House, GT Road', 25000, 25, 'regular'],
            ['Adeel', 'Raza', 'House 19, Faisal Colony', 10000, 5, 'inactive'],
        ];

        $record = app(RecordKhataEntry::class);
        $notes = ['Monthly rashan', 'Flour, sugar and oil', 'Milk and tea', 'Biscuits and toffees for kids', 'Soap and detergent', 'Rice 5kg and daal', 'Cold drinks for guests', 'Ghee and masala'];

        foreach ($customers as [$first, $last, $address, $limit, $offset, $scenario]) {
            $account = KhataAccount::firstOrCreate(['first_name' => $first, 'last_name' => $last], [
                'phone' => $this->phone(),
                'address' => $address,
                'monthly_limit' => $limit,
                'payment_day' => $this->today->addDays($offset)->day,
                'is_active' => $scenario !== 'inactive',
            ]);
            $account->forceFill(['created_at' => $this->today->subDays(75)])->saveQuietly();

            // Credits every few days over the last two months, sized to the customer's limit
            // (about three quarters of the limit per month; customers who stopped paying buy less).
            $credits = [];
            $typicalCredit = match (true) {
                $limit <= 0 => 700,
                $scenario === 'overdue' => $limit / 32,
                default => $limit / 20,
            };

            for ($daysAgo = 62; $daysAgo >= 0; $daysAgo -= mt_rand(2, 6)) {
                $credits[$this->today->subDays($daysAgo)->toDateString()] = (int) max(100, round($typicalCredit * mt_rand(50, 150) / 100 / 50) * 50);
            }

            if ($scenario === 'inactive') {
                $credits = array_slice($credits, 0, 4, true);
            }

            // Due dates that have passed since the account opened.
            $dueDates = collect([2, 1, 0])
                ->map(fn (int $monthsAgo) => $account->dueDateInMonth($this->today->subMonthsNoOverflow($monthsAgo)))
                ->filter(fn (CarbonImmutable $due) => $due->lessThan($this->today) && $due->greaterThan($this->today->subDays(62)))
                ->values();

            if ($scenario === 'overdue') {
                $dueDates = $dueDates->take(1); // paid once, then stopped paying
            }

            $events = collect($credits)->map(fn (int $amount, string $date) => ['date' => $date, 'type' => 'credit', 'amount' => $amount])
                ->values()
                ->merge($dueDates->map(fn (CarbonImmutable $due) => ['date' => $due->toDateString(), 'type' => 'payment', 'amount' => 0]))
                ->sortBy(fn (array $event) => $event['date'].($event['type'] === 'payment' ? '1' : '0'))
                ->values();

            $balance = 0.0;

            foreach ($events as $event) {
                if ($event['type'] === 'credit') {
                    $record->handle($account, KhataEntryType::Credit, $event['amount'], $this->staff->random(), note: $notes[array_rand($notes)], entryDate: $event['date']);
                    $balance += $event['amount'];
                } elseif ($balance > 0) {
                    $method = mt_rand(1, 4) === 1 ? PaymentMethod::Bank : PaymentMethod::Cash;
                    $record->handle($account, KhataEntryType::Payment, $balance, $this->staff->random(), $method, 'Monthly payment', $event['date']);
                    $balance = 0.0;
                }
            }

            if ($scenario === 'over_limit' && $balance <= $limit) {
                $record->handle($account, KhataEntryType::Credit, $limit - $balance + 2200, $this->staff->random(), note: 'Wedding function supplies', entryDate: $this->today->subDays(2)->toDateString());
            }

            if (in_array($scenario, ['settled', 'inactive'], true) && $account->outstandingBalance() > 0) {
                $record->handle($account, KhataEntryType::Payment, $account->outstandingBalance(), $this->staff->random(), PaymentMethod::Cash, 'Cleared full balance', $this->today->subDays(1)->toDateString());
            }
        }
    }

    // ------------------------------------------------------------------ cash

    /**
     * Daily cash counts for the last 30 days (today is left for the user to count).
     * Days older than two are finalized by an administrator.
     */
    private function seedCashClosings(): void
    {
        $submit = app(SubmitCashClosing::class);
        $notes = Setting::denominations();
        $closedDay = $this->today->subDays(12)->toDateString(); // shop closed one day

        for ($daysAgo = 30; $daysAgo >= 1; $daysAgo--) {
            $date = $this->today->subDays($daysAgo);

            if ($date->toDateString() === $closedDay) {
                continue;
            }

            $weekendBoost = in_array($date->dayOfWeek, [5, 6, 0], true) ? 1.15 : 1.0;
            $sales = (int) round(mt_rand(22000, 46000) * $weekendBoost, -1);
            $coins = mt_rand(0, 9) * 10;

            $existing = CashClosing::query()->whereDate('closing_date', $date->toDateString())->exists();

            if ($existing) {
                continue;
            }

            $opening = (float) (CashClosing::query()->whereDate('closing_date', '<', $date->toDateString())->orderByDesc('closing_date')->value('kept_in_shop') ?? 0);
            $khataCash = (float) DB::table('khata_entries')
                ->where('type', KhataEntryType::Payment->value)
                ->where('payment_method', PaymentMethod::Cash->value)
                ->whereDate('entry_date', $date->toDateString())
                ->sum('amount');

            $counted = $sales + $opening + $khataCash;
            $keptInShop = min($counted, mt_rand(4, 10) * 500);

            $closing = $submit->handle(
                $date->toDateString(),
                $this->breakIntoNotes((int) round($counted - $coins), $notes),
                $coins,
                $keptInShop,
                $this->staff->random(),
            );

            if ($daysAgo > 2) {
                $closing->forceFill([
                    'status' => CashClosingStatus::Finalized,
                    'finalized_by' => $this->admin->id,
                    'finalized_at' => $date->addDay()->setTime(10, 0),
                ])->save();
            }
        }
    }

    /**
     * Split an amount into a realistic mix of notes (larger notes first, some change in small notes).
     *
     * @param  list<int>  $notes  largest first
     * @return array<int, int> note => count
     */
    private function breakIntoNotes(int $amount, array $notes): array
    {
        $counts = [];
        $remaining = $amount;
        $smallest = (int) end($notes);

        foreach ($notes as $note) {
            if ($note === $smallest) {
                $counts[$note] = intdiv($remaining, $note);
                $remaining -= $counts[$note] * $note;
                break;
            }

            $max = intdiv($remaining, $note);
            // Keep some amount for smaller notes so the drawer looks real.
            $counts[$note] = $max > 0 ? mt_rand((int) floor($max * 0.6), $max) : 0;
            $remaining -= $counts[$note] * $note;
        }

        return array_filter($counts);
    }

    // ------------------------------------------------------------------ helpers

    /**
     * Split $total into $parts near-equal whole numbers (later parts get the remainder).
     *
     * @return array<int, int>
     */
    private function split(int $total, int $parts): array
    {
        if ($parts <= 0) {
            return [];
        }

        $base = intdiv($total, $parts);
        $result = array_fill(0, $parts, $base);

        for ($i = 0; $i < $total - $base * $parts; $i++) {
            $result[$parts - 1 - $i]++;
        }

        return $result;
    }

    private function chance(float $probability): bool
    {
        return mt_rand() / mt_getrandmax() < $probability;
    }

    private function phone(): string
    {
        return '03'.mt_rand(0, 4).mt_rand(0, 9).str_pad((string) mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT);
    }
}
