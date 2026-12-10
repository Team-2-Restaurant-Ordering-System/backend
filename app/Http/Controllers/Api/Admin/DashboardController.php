<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiningSession;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    /**
     * Return operational overview metrics, zone occupancy, and recent orders.
     */
    public function index(): JsonResponse
    {
        $today = today();

        $tables = RestaurantTable::all();
        $totalTables = $tables->count();
        $occupiedTables = $tables->where('status', 'occupied')->count();
        $availableTables = $tables->where('status', 'available')->count();
        $reservedTables = $tables->where('status', 'reserved')->count();
        $cleaningTables = $tables->where('status', 'cleaning')->count();

        $activeSessions = DiningSession::whereIn('status', ['active', 'ordering', 'dining', 'bill_requested'])->get();

        $todayOrdersQuery = Order::whereDate('created_at', $today);
        $todayOrdersCount = (clone $todayOrdersQuery)->count();
        $pendingOrders = Order::where('status', 'pending')->count();
        $inKitchenOrders = Order::whereIn('status', ['preparing', 'in_kitchen', 'in_progress'])->count();
        $readyOrders = Order::where('status', 'ready')->count();

        $todayRevenue = (float) Payment::whereDate('created_at', $today)
            ->whereIn('status', ['paid', 'completed', 'settled'])
            ->sum('amount');

        if ($todayRevenue === 0.0) {
            $todayRevenue = (float) Order::whereDate('created_at', $today)
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount');
        }

        $diningZones = $tables->groupBy('zone')->map(function ($zoneTables, $zoneName) {
            $total = $zoneTables->count();
            $occupied = $zoneTables->where('status', 'occupied')->count();

            return [
                'name' => $zoneName ?: 'Main Dining Room',
                'total_tables' => $total,
                'occupied_tables' => $occupied,
                'available_tables' => $zoneTables->where('status', 'available')->count(),
                'occupancy' => $total > 0 ? (int) round(($occupied / $total) * 100) : 0,
            ];
        })->values();

        $recentOrders = Order::with(['session.table:id,table_number,zone', 'user:id,name'])
            ->withCount('items')
            ->latest()
            ->take(10)
            ->get();

        $activeStaffCount = User::where('status', 'active')
            ->whereHas('role', fn ($q) => $q->whereIn('name', ['waiter', 'kitchen', 'cashier', 'bar']))
            ->count();

        return response()->json([
            'kpis' => [
                'total_tables' => $totalTables,
                'available_tables' => $availableTables,
                'occupied_tables' => $occupiedTables,
                'reserved_tables' => $reservedTables,
                'cleaning_tables' => $cleaningTables,
                'active_sessions' => $activeSessions->count(),
                'seated_guests' => (int) $activeSessions->sum('guest_count'),
                'today_orders' => $todayOrdersCount,
                'pending_orders' => $pendingOrders,
                'in_kitchen_orders' => $inKitchenOrders,
                'ready_orders' => $readyOrders,
                'today_revenue' => round($todayRevenue, 2),
                'total_menu_items' => MenuItem::count(),
                'active_staff' => $activeStaffCount,
            ],
            'dining_zones' => $diningZones,
            'recent_orders' => $recentOrders,
        ]);
    }
}
