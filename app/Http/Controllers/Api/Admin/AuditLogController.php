<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /**
     * Display a paginated listing of audit logs (admin only).
     */
    public function index(Request $request): JsonResponse
    {
        $this->ensureAdmin($request);

        $query = AuditLog::with('user:id,name,email,role_id')->latest();

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($action = trim((string) $request->query('action', ''))) {
            $query->where('action', $action);
        }

        if ($userId = $request->query('user_id')) {
            $query->where('user_id', $userId);
        }

        return response()->json($query->paginate(20));
    }

    /**
     * Record a new audit log entry for the authenticated user.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $log = AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => $data['action'],
            'description' => $data['description'] ?? null,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'message' => 'Audit log recorded.',
            'data' => $log->load('user:id,name,email,role_id'),
        ], 201);
    }

    /**
     * Display a single audit log entry (admin only).
     */
    public function show(Request $request, AuditLog $auditLog): JsonResponse
    {
        $this->ensureAdmin($request);

        return response()->json(
            $auditLog->load('user:id,name,email,role_id')
        );
    }

    /**
     * Delete an audit log entry (admin only).
     */
    public function destroy(Request $request, AuditLog $auditLog): JsonResponse
    {
        $this->ensureAdmin($request);

        $auditLog->delete();

        return response()->json([
            'message' => 'Audit log deleted.',
        ]);
    }

    private function ensureAdmin(Request $request): void
    {
        $role = Role::find($request->user()->role_id);

        abort_unless(
            $role && strtolower($role->name) === 'admin',
            403,
            'Admin access required.'
        );
    }
}
