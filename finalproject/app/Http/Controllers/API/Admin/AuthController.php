<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Admin;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // Admin Login
    public function login(Request $request)
    {
        // Validate input
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email|max:255',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $validated = $validator->validated();

        // Find admin by email
        $admin = Admin::where('email', $validated['email'])->first();

        // Check credentials
        if (!$admin || !$admin->password || !Hash::check($validated['password'], $admin->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password'
            ], 401);
        }

        // Generate API token
        $token = $admin->createToken('wildguard-admin-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Admin login successful',
            'admin' => $admin->only(['id', 'name', 'email']),
            'token' => $token,
        ], 200);
    }

    // Admin Logout
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Admin logged out successfully'
        ], 200);
    }

    public function me(Request $request)
{
    return response()->json([
        'success' => true,
        'message' => 'Admin retrieved successfully.',
        'data' => $request->user()->only(['id', 'name', 'email']),
    ], 200);
}
}