<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Engine Parts' => ['Pistons', 'Rings', 'Cylinders', 'Gaskets', 'Bearings'],
            'Brake System' => ['Brake Pads', 'Brake Shoes', 'Brake Discs', 'Brake Cables'],
            'Transmission' => ['Chain & Sprockets', 'Clutch Plates', 'Gearbox Parts'],
            'Electrical' => ['Batteries', 'Spark Plugs', 'Bulbs', 'CDI Units', 'Wiring'],
            'Suspension' => ['Shock Absorbers', 'Front Forks', 'Springs'],
            'Tyres & Tubes' => ['Tyres', 'Tubes', 'Rims'],
            'Body & Frame' => ['Seats', 'Mirrors', 'Handlebars', 'Footpegs'],
            'Fluids & Lubricants' => ['Engine Oil', 'Brake Fluid', 'Grease', 'Coolant'],
            'Filters' => ['Air Filters', 'Oil Filters', 'Fuel Filters'],
            'Accessories' => ['Helmets', 'Gloves', 'Locks', 'Covers'],
        ];

        foreach ($categories as $parentName => $children) {
            $parent = Category::firstOrCreate(
                ['name' => $parentName],
                ['name' => $parentName, 'is_active' => true, 'parent_id' => null]
            );

            foreach ($children as $childName) {
                Category::firstOrCreate(
                    ['name' => $childName, 'parent_id' => $parent->id],
                    ['name' => $childName, 'parent_id' => $parent->id, 'is_active' => true]
                );
            }
        }
    }
}