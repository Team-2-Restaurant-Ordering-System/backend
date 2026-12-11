<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    // GET: /api/orders
    public function index()
    {
        $orders = Order::with([
            'user',
            'session',
            'items',
            'payments',
        ])->latest()->paginate(15);

        return response()->json([
            'success' => true,
            'message' => 'Orders retrieved successfully.',
            'data' => $orders,
        ]);
    }

    // POST: /api/orders
    public function store(Request $request)
    {
        $validated = $request->validate([
            'session_id' => 'nullable|exists:dining_sessions,id',
            'order_type' => 'sometimes|in:dine_in,takeaway,delivery',
            'note' => 'nullable|string',
        ]);

        $order = Order::create([
            'session_id' => $validated['session_id'] ?? null,
            'user_id' => $request->user()->id,
            'order_number' => 'ORD-' . strtoupper(Str::random(10)),
            'order_type' => $validated['order_type'] ?? 'dine_in',
            'status' => 'pending',
            'total_amount' => 0,
            'note' => $validated['note'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Order created successfully.',
            'data' => $order->load(['user', 'session', 'items']),
        ], 201);
    }

    // GET: /api/orders/{id}
    public function show(string $id)
    {
        $order = Order::with([
            'user',
            'session',
            'items.menuItem',
            'payments',
            'statusHistories',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    // PUT: /api/orders/{id}
    public function update(Request $request, string $id)
    {
        $order = Order::findOrFail($id);

        $validated = $request->validate([
            'session_id' => 'sometimes|nullable|exists:dining_sessions,id',
            'order_type' => 'sometimes|in:dine_in,takeaway,delivery',
            'note' => 'sometimes|nullable|string',
        ]);

        $order->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Order updated successfully.',
            'data' => $order->fresh()->load(['user', 'session', 'items']),
        ]);
    }

    // PATCH: /api/orders/{id}/status
    public function updateStatus(Request $request, string $id)
    {
        $request->validate([
            'status' => 'required|string|max:20',
        ]);

        $order = Order::findOrFail($id);

        $order->update([
            'status' => $request->status,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Order status updated successfully.',
            'data' => $order,
        ]);
    }

    // DELETE: /api/orders/{id}
    public function destroy(string $id)
    {
        $order = Order::findOrFail($id);

        if ($order->payments()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete an order that has payments.',
            ], 422);
        }

        $order->delete();

        return response()->json([
            'success' => true,
            'message' => 'Order deleted successfully.',
        ]);
    }
}
