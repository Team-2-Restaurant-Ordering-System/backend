<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            [
                'category' => 'Chef Specials',
                'name' => 'Pan-Seared Chilean Sea Bass',
                'description' => 'Crisp skin sea bass served with saffron cauliflower puree, blistered tomatoes & herb oil.',
                'price' => 34.50,
                'item_type' => 'food',
                'status' => 'available',
            ],
            [
                'category' => 'Main Course',
                'name' => 'Prime Ribeye Steak (10oz)',
                'description' => 'Dry-aged USDA Prime Angus, garlic thyme butter, charred broccolini & red wine jus.',
                'price' => 38.00,
                'item_type' => 'food',
                'status' => 'available',
            ],
            [
                'category' => 'Main Course',
                'name' => 'Wood-Fired Margherita Pizza',
                'description' => 'San Marzano tomato coulis, fresh buffalo mozzarella, fragrant sweet basil & cold-pressed EVOO.',
                'price' => 21.00,
                'item_type' => 'food',
                'status' => 'available',
            ],
            [
                'category' => 'Artisan Pasta',
                'name' => 'Handmade Truffle Tagliatelle',
                'description' => 'Egg pasta tossed in wild porcini mushroom broth, parmigiano reggiano & shaved black truffle.',
                'price' => 26.00,
                'item_type' => 'food',
                'status' => 'available',
            ],
            [
                'category' => 'Appetizers',
                'name' => 'Heirloom Burrata & Peach Salad',
                'description' => 'Creamy artisanal burrata, grilled peaches, wild arugula, pine nuts & aged balsamic glaze.',
                'price' => 18.50,
                'item_type' => 'food',
                'status' => 'available',
            ],
            [
                'category' => 'Appetizers',
                'name' => 'Artisanal Charcuterie Board',
                'description' => 'Cured meats, aged cheeses, fig jam, olives, and toasted sourdough.',
                'price' => 26.00,
                'item_type' => 'food',
                'status' => 'available',
            ],
            [
                'category' => 'Beverages',
                'name' => 'Smoked Rosemary Old Fashioned',
                'description' => 'Bourbon infused with charred rosemary, bitters, orange peel & crystal clear ice ball.',
                'price' => 14.00,
                'item_type' => 'drink',
                'status' => 'available',
            ],
            [
                'category' => 'Beverages',
                'name' => 'San Pellegrino Sparkling 750ml',
                'description' => 'Chilled sparkling mineral water with fresh lime slice.',
                'price' => 7.00,
                'item_type' => 'drink',
                'status' => 'available',
            ],
            [
                'category' => 'Desserts',
                'name' => 'Classic Tiramisu Al Mascarpone',
                'description' => 'House espresso-soaked ladyfingers layered with whipped mascarpone and cocoa dust.',
                'price' => 11.00,
                'item_type' => 'food',
                'status' => 'available',
            ],
        ];

        foreach ($items as $item) {
            $category = Category::where('name', $item['category'])->first();

            MenuItem::firstOrCreate(
                ['name' => $item['name']],
                [
                    'category_id' => $category?->id,
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'item_type' => $item['item_type'],
                    'status' => $item['status'],
                ]
            );
        }
    }
}
