<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Chef Specials',
                'description' => 'Seasonal signature dishes curated by our executive chef.',
                'status' => 'active',
            ],
            [
                'name' => 'Main Course',
                'description' => 'Prime cuts, wood-fired entrees, and hearty mains.',
                'status' => 'active',
            ],
            [
                'name' => 'Artisan Pasta',
                'description' => 'Handmade fresh pasta with classic Italian sauces.',
                'status' => 'active',
            ],
            [
                'name' => 'Appetizers',
                'description' => 'Small plates, artisanal salads, and shareable starters.',
                'status' => 'active',
            ],
            [
                'name' => 'Beverages',
                'description' => 'Craft cocktails, mocktails, sparkling water, and espresso.',
                'status' => 'active',
            ],
            [
                'name' => 'Desserts',
                'description' => 'House-made pastries and classic sweet finishes.',
                'status' => 'active',
            ],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['name' => $category['name']],
                $category
            );
        }
    }
}
