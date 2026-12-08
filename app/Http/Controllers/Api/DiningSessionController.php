<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DiningSession;
use App\Models\RestaurantTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DiningSessionController extends Controller
{
    // GET /api/dining-sessions
    public function index()
    {
        $sessions = DiningSession::with('table')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $sessions
        ]);
    }

    // POST /api/dining-sessions
    public function store(Request $request)
    {
        $validated = $request->validate([
            'table_id' => 'required|exists:restaurant_tables,id',
            'guest_name' => 'nullable|string|max:120',
            'guest_count' => 'required|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        $session = DB::transaction(function () use ($validated) {

            $table = RestaurantTable::whereKey(
                $validated['table_id']
            )->lockForUpdate()->firstOrFail();

            if ($table->status !== 'available') {
                abort(409, 'This table is not available.');
            }

            if ($table->activeSession()->exists()) {
                abort(409, 'This table already has an active session.');
            }

            if ($validated['guest_count'] > $table->capacity) {
                abort(422, 'Guest count exceeds table capacity.');
            }

            $session = DiningSession::create([
                'table_id' => $table->id,
                'session_code' => 'DS-' . Str::upper(Str::random(10)),
                'guest_name' => $validated['guest_name'] ?? null,
                'guest_count' => $validated['guest_count'],
                'status' => 'active',
                'started_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);

            $table->update([
                'status' => 'occupied'
            ]);

            return $session;
        });

        return response()->json([
            'success' => true,
            'message' => 'Dining session opened successfully',
            'data' => $session->load('table')
        ], 201);
    }

    // GET /api/dining-sessions/{id}
    public function show(string $id)
    {
        $session = DiningSession::with([
            'table',
            'orders',
            'payments'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $session
        ]);
    }

    // PUT /api/dining-sessions/{id}
    public function update(Request $request, string $id)
    {
        $session = DiningSession::findOrFail($id);

        $validated = $request->validate([
            'guest_name' => 'sometimes|nullable|string|max:120',
            'guest_count' => 'sometimes|integer|min:1',
            'notes' => 'sometimes|nullable|string',
        ]);

        if (
            isset($validated['guest_count']) &&
            $validated['guest_count'] > $session->table->capacity
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Guest count exceeds table capacity.'
            ], 422);
        }

        $session->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Dining session updated successfully',
            'data' => $session->fresh('table')
        ]);
    }

    // POST /api/dining-sessions/{id}/close
    public function close(string $id)
    {
        $session = DB::transaction(function () use ($id) {

            $session = DiningSession::whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($session->status !== 'active') {
                abort(409, 'Only active sessions can be closed.');
            }

            $table = RestaurantTable::whereKey(
                $session->table_id
            )->lockForUpdate()->firstOrFail();

            $session->update([
                'status' => 'closed',
                'ended_at' => now(),
            ]);

            $table->update([
                'status' => 'available'
            ]);

            return $session;
        });

        return response()->json([
            'success' => true,
            'message' => 'Dining session closed successfully',
            'data' => $session->load('table')
        ]);
    }

    // DELETE /api/dining-sessions/{id}
    public function destroy(string $id)
    {
        $session = DiningSession::findOrFail($id);

        if (
            $session->orders()->exists() ||
            $session->payments()->exists()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete a session with orders or payments.'
            ], 409);
        }

        if ($session->status === 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Close the session before deleting it.'
            ], 409);
        }

        $session->delete();

        return response()->json([
            'success' => true,
            'message' => 'Dining session deleted successfully'
        ]);
    }
}
