<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['name' => 'Piece', 'short_name' => 'pc'],
            ['name' => 'Litre', 'short_name' => 'L'],
            ['name' => 'Kilogram', 'short_name' => 'kg'],
            ['name' => 'Metre', 'short_name' => 'm'],
            ['name' => 'Set', 'short_name' => 'set'],
            ['name' => 'Box', 'short_name' => 'box'],
        ];

        foreach ($units as $unit) {
            Unit::firstOrCreate(['name' => $unit['name']], $unit);
        }
    }
}