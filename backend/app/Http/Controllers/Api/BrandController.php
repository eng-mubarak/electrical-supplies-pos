<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function index()
    {
        return response()->json(Brand::orderBy('name')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:255|unique:brands,name']);
        $brand = Brand::create($data);

        return response()->json(['message' => 'تم إضافة الماركة بنجاح', 'brand' => $brand], 201);
    }

    public function update(Request $request, Brand $brand)
    {
        $data = $request->validate(['name' => 'required|string|max:255|unique:brands,name,'.$brand->id]);
        $brand->update($data);

        return response()->json(['message' => 'تم تحديث الماركة بنجاح', 'brand' => $brand]);
    }

    public function destroy(Brand $brand)
    {
        $brand->delete();

        return response()->json(['message' => 'تم حذف الماركة بنجاح']);
    }
}
