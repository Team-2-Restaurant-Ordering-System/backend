<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    private const STAFF_ROLES = [
        'waiter',
        'kitchen',
        'cashier',
        'bar',
    ];

    /**
     * Display a listing of staff members.
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::with('role')
            ->whereHas('role', function ($q) {
                $q->whereIn('name', self::STAFF_ROLES);
            });

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if (in_array($status, ['active', 'inactive'], true)) {
                $query->where('status', $status);
            }
        }

        $staff = $query->latest()->paginate(15);

        return response()->json($staff);
    }

    /**
     * Store a newly created staff member.
     */
    public function store(Request $request): JsonResponse
    {
        $allowedRoleIds = Role::whereIn('name', self::STAFF_ROLES)->pluck('id')->all();

        $data = $request->validate([
            'role_id' => ['required', 'integer', Rule::in($allowedRoleIds)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:30'],
            'department' => ['nullable', 'string', 'max:50'],
        ]);

        $data['password'] = Hash::make($data['password']);
        $data['status'] = 'active';

        $staff = User::create($data);

        return response()->json([
            'message' => 'Staff created successfully.',
            'data' => $staff->load('role'),
        ], 201);
    }

    /**
     * Display the specified staff member.
     */
    public function show(User $staff): JsonResponse
    {
        $this->ensureStaff($staff);

        return response()->json($staff->load('role'));
    }

    /**
     * Update the specified staff member.
     */
    public function update(Request $request, User $staff): JsonResponse
    {
        $this->ensureStaff($staff);

        $allowedRoleIds = Role::whereIn('name', self::STAFF_ROLES)->pluck('id')->all();

        $data = $request->validate([
            'role_id' => ['sometimes', 'integer', Rule::in($allowedRoleIds)],
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:30'],
            'department' => ['nullable', 'string', 'max:50'],
            'status' => ['sometimes', 'in:active,inactive'],
        ]);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $staff->update($data);

        return response()->json([
            'message' => 'Staff updated successfully.',
            'data' => $staff->load('role'),
        ]);
    }

    /**
     * Update a staff member's active/inactive status.
     */
    public function updateStatus(Request $request, User $staff): JsonResponse
    {
        $this->ensureStaff($staff);

        $data = $request->validate([
            'status' => ['required', 'in:active,inactive'],
        ]);

        DB::transaction(function () use ($staff, $data) {
            $staff->update($data);

            if ($data['status'] === 'inactive') {
                $staff->tokens()->delete();
            }
        });

        return response()->json([
            'message' => 'Staff status updated successfully.',
            'data' => $staff->load('role'),
        ]);
    }

    /**
     * Remove the specified staff member.
     */
    public function destroy(User $staff): JsonResponse
    {
        $this->ensureStaff($staff);

        DB::transaction(function () use ($staff) {
            $staff->tokens()->delete();
            $staff->delete();
        });

        return response()->json([
            'message' => 'Staff deleted successfully.',
        ]);
    }

    private function ensureStaff(User $staff): void
    {
        abort_unless(
            in_array($staff->role?->name, self::STAFF_ROLES, true),
            404
        );
    }
}
