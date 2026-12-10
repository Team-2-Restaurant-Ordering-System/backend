<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    /**
     * Display a listing of roles with their permissions and member counts.
     */
    public function index(): JsonResponse
    {
        $roles = Role::with('permissions')
            ->withCount('users')
            ->orderBy('id')
            ->get();

        $permissions = Permission::orderBy('id')->get();

        return response()->json([
            'roles' => $roles,
            'permissions' => $permissions,
        ]);
    }

    /**
     * Store a newly created role.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:255'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role = DB::transaction(function () use ($data) {
            $role = Role::create([
                'name' => strtolower(trim($data['name'])),
                'description' => $data['description'] ?? null,
            ]);

            if (! empty($data['permission_ids'])) {
                $role->permissions()->sync($data['permission_ids']);
            }

            return $role;
        });

        return response()->json([
            'message' => 'Role created successfully.',
            'data' => $role->load('permissions')->loadCount('users'),
        ], 201);
    }

    /**
     * Display the specified role.
     */
    public function show(Role $role): JsonResponse
    {
        return response()->json(
            $role->load('permissions')->loadCount('users')
        );
    }

    /**
     * Update the specified role and optionally sync its permissions.
     */
    public function update(Request $request, Role $role): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:50', Rule::unique('roles', 'name')->ignore($role->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        if ($role->name === 'admin' && isset($data['name']) && strtolower(trim($data['name'])) !== 'admin') {
            return response()->json([
                'message' => 'The admin role cannot be renamed.',
            ], 422);
        }

        DB::transaction(function () use ($role, $data) {
            $update = [];
            if (isset($data['name'])) {
                $update['name'] = strtolower(trim($data['name']));
            }
            if (array_key_exists('description', $data)) {
                $update['description'] = $data['description'];
            }
            if (! empty($update)) {
                $role->update($update);
            }

            if (array_key_exists('permission_ids', $data)) {
                $role->permissions()->sync($data['permission_ids']);
            }
        });

        return response()->json([
            'message' => 'Role updated successfully.',
            'data' => $role->load('permissions')->loadCount('users'),
        ]);
    }

    /**
     * Sync permissions for a specific role.
     */
    public function syncPermissions(Request $request, Role $role): JsonResponse
    {
        $data = $request->validate([
            'permission_ids' => ['required', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role->permissions()->sync($data['permission_ids']);

        return response()->json([
            'message' => 'Role permissions updated successfully.',
            'data' => $role->load('permissions')->loadCount('users'),
        ]);
    }

    /**
     * Remove the specified role.
     */
    public function destroy(Role $role): JsonResponse
    {
        if ($role->name === 'admin') {
            return response()->json([
                'message' => 'The admin role cannot be deleted.',
            ], 422);
        }

        if ($role->users()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a role that still has assigned users.',
            ], 422);
        }

        $role->permissions()->detach();
        $role->delete();

        return response()->json([
            'message' => 'Role deleted successfully.',
        ]);
    }
}
