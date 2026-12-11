<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
        ]);
        try {
            return DB::transaction(function () use ($data) {
                return $this->authenticated(User::create($data), 201);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => 'email'])]);
        }
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|string|email|max:255', 'password' => 'required|string']);
        return DB::transaction(function () use ($data) {
            $user = User::where('email', $data['email'])->lockForUpdate()->first();
            if (!$user?->password || !Hash::check($data['password'], $user->password)) {
                return response()->json(['success' => false, 'message' => 'Invalid email or password'], 401);
            }
            return $this->authenticated($user);
        });
    }

    private function authenticated(User $user, int $status = 200)
    {
        return response()->json([
            'success' => true,
            'message' => $status === 201 ? 'Account created successfully' : 'Login successful',
            'user' => $user->only(['id', 'name', 'email', 'phone', 'email_verified_at']),
            'token' => $user->createToken('wildguard-user-token')->plainTextToken,
        ], $status);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['success' => true, 'message' => 'Logged out successfully']);
    }

    public function googleRedirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function googleCallback()
    {
        try {
            // Socialite consumes the state in the browser's web session before exchanging the code.
            $identity = Socialite::driver('google')->user();
            $subject = $identity->getId();
            $email = Str::lower(trim((string) $identity->getEmail()));
            if (!is_string($subject) || $subject === '' || strlen($subject) > 255
                || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255
                || !in_array($identity->user['email_verified'] ?? null, [true, 'true'], true)) {
                return response()->json(['success' => false, 'message' => 'Verified Google identity required.'], 403);
            }
            return DB::transaction(function () use ($identity, $email, $subject) {
                $user = User::withTrashed()->where('google_id', $subject)->lockForUpdate()->first();
                if ($user?->trashed()) {
                    return response()->json(['success' => false, 'message' => 'Google authentication failed'], 403);
                }
                if (!$user) {
                    if (User::withTrashed()->where('email', $email)->exists()) {
                        return response()->json(['success' => false, 'message' => 'Unable to link this Google account.'], 409);
                    }
                    $user = new User(['name' => Str::limit($identity->getName() ?: $email, 255, ''),
                        'email' => $email, 'google_id' => $subject]);
                }
                if (!$user->email_verified_at && Str::lower($user->email) === $email) {
                    $user->email_verified_at = now();
                }
                $user->save();
                return response()->view('user.auth.google-callback', [
                    'user' => $user->only(['id', 'name', 'email']),
                    'token' => $user->createToken('wildguard-user-token')->plainTextToken,
                ])->header('Cache-Control', 'no-store');
            });
        } catch (\Exception $exception) {
            return response()->json(['success' => false, 'message' => 'Google authentication failed'], 401);
        }
    }
}
