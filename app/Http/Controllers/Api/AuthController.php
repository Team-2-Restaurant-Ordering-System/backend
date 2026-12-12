<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Normalize email addresses consistently for case-insensitive lookups.
     */
    private function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    /**
     * Look up a user by email regardless of database collation.
     */
    private function findUserByEmail(string $email): ?User
    {
        return User::whereRaw('LOWER(email) = ?', [$this->normalizeEmail($email)])->first();
    }

    public function login(LoginRequest $request)
    {
        $data = $request->validated();

        $user = $this->findUserByEmail($data['email']);

        // Verify credentials
        if (!$user || !Hash::check(
            $data['password'], $user->password
        )) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password.',
            ], 401);
        }

        if ($user->status === 'inactive') {
            return response()->json([
                'success' => false,
                'message' => 'Your account is inactive.',
            ], 403);
        }

        // Get user role
        $user->load('role');

        // Generate token
        $token = $user->createToken(
            'auth_token',
            ['*'],
            now()->addHours(8)
        )->plainTextToken;

        // Return response
        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->name,
            ],
        ], 200);
    }
    public function logout(Request $request){
        $request ->user()->currentAccessToken()->delete();
        return response()->json([
            'success' => true,
            'message' => 'Logout successful',
        ],200);
    }

    public function register(Request $request): JsonResponse
    {
        $request->merge([
            'email' => $this->normalizeEmail((string) $request->input('email', '')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string'],
        ]);

        $roleName = strtolower(trim($data['role']));
        $role = Role::where('name', $roleName)->first();

        if (! $role) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid role selected.',
            ], 422);
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Account created successfully.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $role->name,
            ],
        ], 201);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $email = $this->normalizeEmail((string) $request->input('email', ''));
        $request->merge(['email' => $email]);

        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = $this->findUserByEmail($email);
        if (! $user) {
            return response()->json([
                'message' => 'The selected email is invalid.',
                'errors' => [
                    'email' => ['The selected email is invalid.'],
                ],
            ], 422);
        }

        $user->update([
            'password' => Hash::make($data['password']),
        ]);
        $user->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Your password was updated.',
        ]);
    }
}
