<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    /**
     * تسجيل الدخول وإصدار Token
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات غير صحيحة',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = \App\Models\User::where('username', $request->username)->first();

        if (! $user || ! \Illuminate\Support\Facades\Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'اسم المستخدم أو كلمة المرور غير صحيحة',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'هذا الحساب غير مفعل، يرجى مراجعة مدير النظام',
            ], 403);
        }

        // حذف التوكنات القديمة (اختياري - جلسة واحدة فقط)
        // $user->tokens()->delete();

        $token = $user->createToken('pos-token')->plainTextToken;

        $user->load('role.permissions');

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح',
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    /**
     * بيانات المستخدم الحالي
     */
    public function me(Request $request)
    {
        $user = $request->user();
        $user->load('role.permissions');

        return response()->json([
            'user' => $this->formatUser($user),
        ]);
    }

    /**
     * تسجيل الخروج (حذف التوكن الحالي فقط)
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'تم تسجيل الخروج بنجاح',
        ]);
    }

    private function formatUser($user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'role' => [
                'id' => $user->role->id,
                'name' => $user->role->name,
                'name_ar' => $user->role->name_ar,
            ],
            'permissions' => $user->isAdmin()
                ? \App\Models\Permission::pluck('name')
                : $user->role->permissions->pluck('name'),
        ];
    }
}
