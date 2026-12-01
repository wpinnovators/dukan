<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    /**
     * Default stock units used in the shop.
     */
    public function run(): void
    {
        foreach (['Box (Dabba)', 'Carton', 'Packet', 'Bag', 'Bottle', 'Tin', 'Kg', 'Dozen', 'Piece'] as $name) {
            Unit::firstOrCreate(['name' => $name]);
        }
    }
}
