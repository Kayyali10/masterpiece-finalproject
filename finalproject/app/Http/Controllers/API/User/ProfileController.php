<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    private const FIELDS = ['id', 'name', 'email', 'phone', 'email_verified_at', 'created_at', 'updated_at'];

    public function show(Request $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'Profile retrieved successfully',
            'data' => $request->user()->only(self::FIELDS),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $user->update($request->validate([
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'sometimes|nullable|string|max:20',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث معلومات الملف الشخصي بنجاح.',
            'data' => $user->only(self::FIELDS),
        ]);
    }

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed|different:current_password',
        ]);

        return DB::transaction(function () use ($request, $validated) {
            $user = $request->user()->newQuery()->lockForUpdate()->findOrFail($request->user()->id);
            if (!$user->password) {
                return response()->json(['success' => false, 'message' => 'لا توجد كلمة مرور لهذا الحساب.'], 422);
            }
            if (!Hash::check($validated['current_password'], $user->password)) {
                $message = 'كلمة المرور الحالية غير صحيحة.';
                return response()->json([
                    'success' => false, 'message' => $message, 'errors' => ['current_password' => [$message]],
                ], 422);
            }

            $user->update(['password' => $validated['password']]);
            $user->tokens()->delete();
            NotificationService::sendToUser($user->id, 'أمان الحساب', 'تم تغيير كلمة المرور بنجاح.', Notification::TYPE_SYSTEM);

            return response()->json(['success' => true, 'message' => 'تم تغيير كلمة المرور بنجاح.']);
        });
    }
}
