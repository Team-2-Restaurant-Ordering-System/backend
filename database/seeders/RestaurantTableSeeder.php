<?php

namespace Database\Seeders;

use App\Models\RestaurantTable;
use Illuminate\Database\Seeder;

class RestaurantTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tables = [
            [
                'table_number' => 'T-01',
                'name' => 'Window Two-Top',
                'zone' => 'Main Dining Room',
                'shape' => 'Square',
                'qr_token' => 'ROS-T01-MAIN',
                'capacity' => 2,
                'status' => 'available',
                'notes' => 'Near front window, quiet corner',
            ],
            [
                'table_number' => 'T-02',
                'name' => 'Center Booth',
                'zone' => 'Main Dining Room',
                'shape' => 'Booth',
                'qr_token' => 'ROS-T02-MAIN',
                'capacity' => 4,
                'status' => 'occupied',
                'notes' => 'Plush leather booth',
            ],
            [
                'table_number' => 'T-03',
                'name' => 'Oak Four-Top',
                'zone' => 'Main Dining Room',
                'shape' => 'Square',
                'qr_token' => 'ROS-T03-MAIN',
                'capacity' => 4,
                'status' => 'reserved',
                'notes' => 'Reserved for 1:15 PM (VIP)',
            ],
            [
                'table_number' => 'T-04',
                'name' => 'Chef View Table',
                'zone' => 'Main Dining Room',
                'shape' => 'Round',
                'qr_token' => 'ROS-T04-MAIN',
                'capacity' => 2,
                'status' => 'occupied',
                'notes' => 'Direct view of open kitchen pass',
            ],
            [
                'table_number' => 'T-05',
                'name' => 'Family Round',
                'zone' => 'Main Dining Room',
                'shape' => 'Round',
                'qr_token' => 'ROS-T05-MAIN',
                'capacity' => 6,
                'status' => 'cleaning',
                'notes' => 'Bussing in progress',
            ],
            [
                'table_number' => 'T-08',
                'name' => 'Grand Banquet',
                'zone' => 'Main Dining Room',
                'shape' => 'Banquet',
                'qr_token' => 'ROS-T08-MAIN',
                'capacity' => 8,
                'status' => 'available',
                'notes' => 'Expandable for tasting menus',
            ],
            [
                'table_number' => 'P-01',
                'name' => 'Garden Pergola',
                'zone' => 'Patio & Veranda',
                'shape' => 'Round',
                'qr_token' => 'ROS-P01-PATIO',
                'capacity' => 4,
                'status' => 'occupied',
                'notes' => 'Shaded patio seating with heater',
            ],
            [
                'table_number' => 'P-02',
                'name' => 'Veranda Corner',
                'zone' => 'Patio & Veranda',
                'shape' => 'Square',
                'qr_token' => 'ROS-P02-PATIO',
                'capacity' => 4,
                'status' => 'available',
                'notes' => 'Pet-friendly outdoor table',
            ],
            [
                'table_number' => 'BAR-01',
                'name' => 'Bar High-Top A',
                'zone' => 'Bar & High-Tops',
                'shape' => 'High-Top',
                'qr_token' => 'ROS-B01-BAR',
                'capacity' => 2,
                'status' => 'available',
                'notes' => 'Quick service cocktail seating',
            ],
            [
                'table_number' => 'BAR-03',
                'name' => 'Lounge High-Top C',
                'zone' => 'Bar & High-Tops',
                'shape' => 'High-Top',
                'qr_token' => 'ROS-B03-BAR',
                'capacity' => 4,
                'status' => 'occupied',
                'notes' => 'Near espresso & cocktail bar',
            ],
            [
                'table_number' => 'PRV-01',
                'name' => 'The Cellar Room',
                'zone' => 'Private Dining',
                'shape' => 'Banquet',
                'qr_token' => 'ROS-PRV01-VIP',
                'capacity' => 10,
                'status' => 'out_of_service',
                'notes' => 'AV setup maintenance until 5:00 PM',
            ],
        ];

        foreach ($tables as $table) {
            RestaurantTable::firstOrCreate(
                ['table_number' => $table['table_number']],
                $table
            );
        }
    }
}
