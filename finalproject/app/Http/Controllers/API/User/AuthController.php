<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        // Validate user input
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Return validation errors
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Get validated data
        $validated = $validator->validated();

        // Create new user
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
        ]);

        // Generate API token
        $token = $user->createToken('wildguard-user-token')->plainTextToken;

        // Return response
        return response()->json([
            'success' => true,
            'message' => 'Account created successfully',
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        // Validate user input
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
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

        // Find user by email
        $user = User::where('email', $validated['email'])->first();

        // Check user credentials
        if (
            !$user || !$user->password ||
            !Hash::check($validated['password'], $user->password)
        ) {

            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password'
            ], 401);
        }

        // Generate API token
        $token = $user->createToken('wildguard-user-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'user' => $user,
            'token' => $token,
        ], 200);
    }

    public function logout(Request $request)
    {
        // Delete current access token
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ], 200);
    }

    // يحوّل المستخدم إلى صفحة تسجيل الدخول الخاصة بـ Google
    public function googleRedirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function googleCallback()
    {
        try {
            // Get user information from Google
            $googleUser = Socialite::driver('google')->user();

            if (!$googleUser->getEmail() || !$googleUser->user['email_verified']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Google email must be verified.'
                ], 403);
            }

            // Find user by Google ID
            $user = User::where('google_id', $googleUser->getId())->first();

            // If user does not exist, check email
            if (!$user) {

                $existingUser = User::where('email', $googleUser->getEmail())->first();

                // Prevent automatic account linking
                if ($existingUser) {
                    return response()->json([
                        'success' => false,
                        'message' => 'An account with this email already exists. Please login using your email and password first.'
                    ], 409);
                }

                // Create new Google user
                $user = User::create([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'password' => null,
                ]);
            }

            // Generate API token
            $token = $user->createToken('wildguard-user-token')->plainTextToken;

            return response()->view('user.auth.google-callback', [
                'user' => $user->only(['id', 'name', 'email', 'phone']),
                'token' => $token,
            ])->header('Cache-Control', 'no-store');
            
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Google authentication failed'
            ], 401);
        }
    }
}