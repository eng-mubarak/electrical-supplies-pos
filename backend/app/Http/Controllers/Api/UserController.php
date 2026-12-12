<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        return response()->json(User::with('role')->orderBy('name')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:100|unique:users,username',
            'phone' => 'nullable|string|max:50',
            'password' => 'required|string|min:6',
            'role_id' => 'required|exists:roles,id',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role_id' => $data['role_id'],
            'is_active' => true,
        ]);

        return response()->json(['message' => 'تم إضافة المستخدم بنجاح', 'user' => $user->load('role')], 201);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:100|unique:users,username,'.$user->id,
            'phone' => 'nullable|string|max:50',
            'role_id' => 'required|exists:roles,id',
            'is_active' => 'boolean',
            'password' => 'nullable|string|min:6',
        ]);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return response()->json(['message' => 'تم تحديث المستخدم بنجاح', 'user' => $user->load('role')]);
    }

    public function destroy(Request $request, User $user)
    {
        if ($request->user()->id === $user->id) {
            return response()->json(['message' => 'لا يمكنك حذف حسابك الخاص'], 422);
        }
        $user->delete();

        return response()->json(['message' => 'تم حذف المستخدم بنجاح']);
    }

    /**
     * إدارة الأدوار والصلاحيات
     */
    public function roles()
    {
        return response()->json(Role::with('permissions')->get());
    }

    public function updateRolePermissions(Request $request, Role $role)
    {
        if ($role->name === 'admin') {
            return response()->json(['message' => 'دور المدير يملك كل الصلاحيات تلقائيًا ولا يمكن تعديله'], 422);
        }

        $data = $request->validate(['permission_ids' => 'required|array']);
        $role->permissions()->sync($data['permission_ids']);

        return response()->json(['message' => 'تم تحديث صلاحيات الدور بنجاح', 'role' => $role->load('permissions')]);
    }
}
