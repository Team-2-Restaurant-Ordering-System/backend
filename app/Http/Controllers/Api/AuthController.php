<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        $data = $request->validated();

        // Find user
        $user = User::where('email', $data['email'])->first();

        // Verify credentials
        if (!$user || !Hash::check(
            $data['password'], $user->password
        )) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password.',
            ], 401);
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
}
