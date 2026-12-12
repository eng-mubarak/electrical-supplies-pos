<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function index()
    {
        return response()->json(Unit::orderBy('name_ar')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'name_ar' => 'required|string|max:100',
        ]);
        $unit = Unit::create($data);

        return response()->json(['message' => 'تم إضافة الوحدة بنجاح', 'unit' => $unit], 201);
    }

    public function destroy(Unit $unit)
    {
        if ($unit->products()->exists()) {
            return response()->json(['message' => 'لا يمكن حذف وحدة مستخدمة في منتجات'], 422);
        }
        $unit->delete();

        return response()->json(['message' => 'تم حذف الوحدة بنجاح']);
    }
}
