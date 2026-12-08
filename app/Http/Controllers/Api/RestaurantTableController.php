<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RestaurantTable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RestaurantTableController extends Controller
{
    /**
     * Display all restaurant tables.
     * GET /api/restaurant-tables
     */
    public function index()
    {
        $tables = RestaurantTable::with('activeSession')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Restaurant tables retrieved successfully',
            'data' => $tables
        ], 200);
    }

    /**
     * Create a new restaurant table.
     * POST /api/restaurant-tables
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'table_number' => 'required|string|max:20|unique:restaurant_tables,table_number',
            'name' => 'nullable|string|max:100',
            'zone' => 'nullable|string|max:80',
            'shape' => 'nullable|string|max:40',
            'qr_token' => 'nullable|string|max:255|unique:restaurant_tables,qr_token',
            'capacity' => 'sometimes|integer|min:1',
            'status' => 'sometimes|in:available,occupied,reserved,maintenance',
            'notes' => 'nullable|string',
        ]);

        // Generate QR token automatically if not provided
        $validated['qr_token'] = $validated['qr_token']
            ?? Str::uuid()->toString();

        $table = RestaurantTable::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Restaurant table created successfully',
            'data' => $table
        ], 201);
    }

    /**
     * Display a specific restaurant table.
     * GET /api/restaurant-tables/{id}
     */
    public function show(string $id)
    {
        $table = RestaurantTable::with([
            'diningSessions',
            'activeSession'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Restaurant table retrieved successfully',
            'data' => $table
        ], 200);
    }

    /**
     * Update a restaurant table.
     * PUT /api/restaurant-tables/{id}
     */
    public function update(Request $request, string $id)
    {
        $table = RestaurantTable::findOrFail($id);

        $validated = $request->validate([
            'table_number' => 'sometimes|required|string|max:20|unique:restaurant_tables,table_number,' . $id,
            'name' => 'sometimes|nullable|string|max:100',
            'zone' => 'sometimes|string|max:80',
            'shape' => 'sometimes|string|max:40',
            'qr_token' => 'sometimes|required|string|max:255|unique:restaurant_tables,qr_token,' . $id,
            'capacity' => 'sometimes|integer|min:1',
            'status' => 'sometimes|in:available,occupied,reserved,maintenance',
            'notes' => 'sometimes|nullable|string',
        ]);

        // Prevent reducing capacity below the active guest count
        if (
            isset($validated['capacity']) &&
            $table->activeSession &&
            $validated['capacity'] < $table->activeSession->guest_count
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Capacity cannot be less than the current guest count.'
            ], 422);
        }

        // Do not manually change occupancy while a session is active
        if (
            isset($validated['status']) &&
            $table->activeSession &&
            $validated['status'] !== 'occupied'
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Close the active dining session before changing table status.'
            ], 409);
        }

        $table->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Restaurant table updated successfully',
            'data' => $table->fresh('activeSession')
        ], 200);
    }

    /**
     * Delete a restaurant table.
     * DELETE /api/restaurant-tables/{id}
     */
    public function destroy(string $id)
    {
        $table = RestaurantTable::findOrFail($id);

        // Prevent deleting a table with session history
        if ($table->diningSessions()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete a table that has dining session records.'
            ], 409);
        }

        $table->delete();

        return response()->json([
            'success' => true,
            'message' => 'Restaurant table deleted successfully'
        ], 200);
    }
}
