<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    // 1. Display All Users
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'verified' => 'nullable|in:yes,no',
            'account_type' => 'nullable|in:google,email',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = User::query();

        // Search
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Email Verification Filter
        if ($request->verified === 'yes') {
            $query->whereNotNull('email_verified_at');
        }

        if ($request->verified === 'no') {
            $query->whereNull('email_verified_at');
        }

        // Account Type Filter
        if ($request->account_type === 'google') {
            $query->whereNotNull('google_id');
        }

        if ($request->account_type === 'email') {
            $query->whereNull('google_id');
        }

        $users = $query
            ->withCount([
                'creatureReports',
                'biteReports',
            ])
            ->latest()
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        $users->getCollection()->each(function ($user) {
            $user->setAttribute(
                'account_type',
                $user->google_id ? 'google' : 'email'
            );
        });

        return response()->json([
            'success' => true,
            'message' => 'Users retrieved successfully',
            'data' => $users,
        ], 200);
    }

    // 2. Display a Specific User
    public function show($id)
    {
        $user = User::withCount([
            'creatureReports',
            'biteReports',
            'addresses',
            'orders',
            'donations',
            'contactMessages',
        ])->findOrFail($id);

        $user->setAttribute(
            'account_type',
            $user->google_id ? 'google' : 'email'
        );

        return response()->json([
            'success' => true,
            'message' => 'User retrieved successfully',
            'data' => $user,
        ], 200);
    }

    // 3. Create a New User
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'data' => $user,
        ], 201);
    }

    // 4. Update User Information
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',

            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            'phone' => 'sometimes|nullable|string|max:20',
        ]);

        $emailChanged = isset($validated['email'])
            && $validated['email'] !== $user->email;

        // Prevent changing Google-linked email
        if ($emailChanged && $user->google_id) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot change the email of a Google-linked account',
            ], 422);
        }

        DB::transaction(function () use (
            $user,
            $validated,
            $emailChanged
        ) {
            $user->fill($validated);

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $user->save();

            if ($emailChanged) {
                $user->tokens()->delete();
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => $user->fresh(),
        ], 200);
    }

    // 5. Soft Delete User
    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            $user = User::lockForUpdate()->findOrFail($id);
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully',
        ], 200);
    }

    // 6. Display Deleted Users
    public function trashed(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = User::onlyTrashed();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query
            ->orderByDesc('deleted_at')
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Deleted users retrieved successfully',
            'data' => $users,
        ], 200);
    }

    // 7. Restore Deleted User
    public function restore($id)
    {
        $user = User::onlyTrashed()->findOrFail($id);

        $user->restore();

        return response()->json([
            'success' => true,
            'message' => 'User restored successfully',
            'data' => $user->fresh(),
        ], 200);
    }
}
