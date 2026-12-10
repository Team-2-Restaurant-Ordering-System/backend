<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Display a listing of the authenticated user's notifications.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $query = Notification::forUser($userId)->latest();

        if ($request->boolean('unread')) {
            $query->unread();
        }

        return response()->json([
            'data' => $query->get(),
            'unread_count' => Notification::forUser($userId)->unread()->count(),
        ]);
    }

    /**
     * Store a newly created notification (admin only).
     */
    public function store(Request $request): JsonResponse
    {
        $role = Role::find($request->user()->role_id);

        abort_unless(
            $role && strtolower($role->name) === 'admin',
            403,
            'Admin access required.'
        );

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'dining_session_id' => ['nullable', 'integer', 'exists:dining_sessions,id'],
            'type' => ['required', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:10000'],
            'data' => ['nullable', 'array'],
        ]);

        $validated['is_read'] = false;

        $notification = Notification::create($validated);

        return response()->json([
            'message' => 'Notification created successfully.',
            'data' => $notification,
        ], 201);
    }

    /**
     * Display the specified notification.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $notification = Notification::forUser($request->user()->id)->findOrFail($id);

        return response()->json($notification);
    }

    /**
     * Update the specified notification (e.g., toggle read state).
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $notification = Notification::forUser($request->user()->id)->findOrFail($id);

        $data = $request->validate([
            'is_read' => ['required', 'boolean'],
        ]);

        if ($data['is_read']) {
            $notification->markAsRead();
        } else {
            $notification->update([
                'is_read' => false,
                'read_at' => null,
            ]);
        }

        return response()->json([
            'message' => 'Notification updated successfully.',
            'data' => $notification->fresh(),
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = Notification::forUser($request->user()->id)->findOrFail($id);
        $notification->markAsRead();

        return response()->json([
            'message' => 'Notification marked as read.',
            'data' => $notification->fresh(),
        ]);
    }

    /**
     * Mark all notifications for the authenticated user as read.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        Notification::forUser($request->user()->id)
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json([
            'message' => 'All notifications marked as read.',
        ]);
    }

    /**
     * Remove the specified notification.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $notification = Notification::forUser($request->user()->id)->findOrFail($id);
        $notification->delete();

        return response()->json([
            'message' => 'Notification deleted successfully.',
        ]);
    }
}
