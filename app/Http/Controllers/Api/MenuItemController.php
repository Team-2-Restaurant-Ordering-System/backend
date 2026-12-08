<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use Illuminate\Http\Request;

class MenuItemController extends Controller
{
    // GET /api/menu-items
    public function index(Request $request)
    {
        $query = MenuItem::with('category');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('item_type')) {
            $query->where('item_type', $request->item_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $items = $query->latest()->get();

        return response()->json([
            'success' => true,
            'data' => $items
        ]);
    }

    // POST /api/menu-items
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:200',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0|max:99999999.99',
            'image' => 'nullable|string|max:200',
            'item_type' => 'sometimes|string|max:20',
            'status' => 'sometimes|string|max:20',
        ]);

        $item = MenuItem::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Menu item created successfully',
            'data' => $item->load('category')
        ], 201);
    }

    // GET /api/menu-items/{id}
    public function show(string $id)
    {
        $item = MenuItem::with('category')
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $item
        ]);
    }

    // PUT /api/menu-items/{id}
    public function update(Request $request, string $id)
    {
        $item = MenuItem::findOrFail($id);

        $validated = $request->validate([
            'category_id' => 'sometimes|nullable|exists:categories,id',
            'name' => 'sometimes|required|string|max:200',
            'description' => 'sometimes|nullable|string',
            'price' => 'sometimes|required|numeric|min:0|max:99999999.99',
            'image' => 'sometimes|nullable|string|max:200',
            'item_type' => 'sometimes|string|max:20',
            'status' => 'sometimes|string|max:20',
        ]);

        $item->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Menu item updated successfully',
            'data' => $item->fresh('category')
        ]);
    }

    // DELETE /api/menu-items/{id}
    public function destroy(string $id)
    {
        $item = MenuItem::findOrFail($id);

        if ($item->orderItems()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete a menu item that has order history.'
            ], 409);
        }

        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Menu item deleted successfully'
        ]);
    }
}
