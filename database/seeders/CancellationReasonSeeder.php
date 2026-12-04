<?php

namespace Database\Seeders;

use App\Models\CancellationReason;
use App\Models\DiningSession;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Database\Seeder;

class CancellationReasonSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::first();
        $table = RestaurantTable::first();

        if (! $user || ! $table) {
            return;
        }

        $session = DiningSession::firstOrCreate(
            ['session_code' => 'SES-2036'],
            [
                'table_id' => $table->id,
                'guest_name' => 'Walk-in Guest',
                'guest_count' => 2,
                'status' => 'cancelled',
                'started_at' => now()->subHours(2),
                'ended_at' => now()->subHours(1)->subMinutes(45),
                'notes' => 'Guest moved before ordering',
            ]
        );

        $cancelledOrder = Order::firstOrCreate(
            ['order_number' => 'ORD-1089'],
            [
                'session_id' => $session->id,
                'user_id' => $user->id,
                'order_type' => 'dine_in',
                'status' => 'cancelled',
                'total_amount' => 42.00,
                'note' => 'Sample cancelled order for cancellation history',
            ]
        );

        $reasons = [
            [
                'reason' => 'Customer changed mind',
                'description' => 'Guest decided to switch to another dish before kitchen prep started.',
            ],
            [
                'reason' => 'Item out of stock',
                'description' => 'Ingredient unavailable during lunch service.',
            ],
            [
                'reason' => 'Duplicate order entry',
                'description' => 'Order was accidentally submitted twice from table tablet.',
            ],
            [
                'reason' => 'Long kitchen wait time',
                'description' => 'Guest requested cancellation due to 25+ minute ticket queue.',
            ],
        ];

        foreach ($reasons as $item) {
            CancellationReason::firstOrCreate(
                [
                    'order_id' => $cancelledOrder->id,
                    'reason' => $item['reason'],
                ],
                [
                    'user_id' => $user->id,
                    'description' => $item['description'],
                ]
            );
        }
    }
}
