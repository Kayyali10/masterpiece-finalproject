<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'message' => 'Profile retrieved successfully',
            'data' => $user->only([
                'id',
                'name',
                'email',
                'phone',
                'email_verified_at',
                'created_at',
                'updated_at',
            ]),
        ], 200);
    }

    public function update(Request $request)
{
    $user = $request->user();

    $validated = $request->validate([
        'name' => 'sometimes|required|string|max:255',
        'phone' => 'sometimes|nullable|string|max:20',
    ]);

    $user->update($validated);

    return response()->json([
        'success' => true,
        'message' => 'Profile updated successfully',
        'data' => $user->only([
            'id',
            'name',
            'email',
            'phone',
            'email_verified_at',
            'created_at',
            'updated_at',
        ]),
    ], 200);
}

public function changePassword(Request $request)
{
    $user = $request->user();

    if (empty($user->password)) {
        return response()->json([
            'success' => false,
            'message' => 'This account does not have a password',
        ], 422);
    }

    $validated = $request->validate([
        'current_password' => 'required|string',
        'password' => 'required|string|min:8|confirmed|different:current_password',
    ]);

    if (!Hash::check(
        $validated['current_password'],
        $user->password
    )) {
        return response()->json([
            'success' => false,
            'message' => 'Current password is incorrect',
        ], 422);
    }

    $user->update([
        'password' => $validated['password'],
    ]);

    $user->tokens()->delete();

    return response()->json([
        'success' => true,
        'message' => 'Password changed successfully. Please login again.',
    ], 200);
}
}