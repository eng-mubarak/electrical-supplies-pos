<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return response()->json(Category::with('children')->whereNull('parent_id')->orderBy('name')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:categories,id',
        ]);

        $category = Category::create($data);

        return response()->json(['message' => 'تم إضافة التصنيف بنجاح', 'category' => $category], 201);
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:categories,id',
        ]);

        $category->update($data);

        return response()->json(['message' => 'تم تحديث التصنيف بنجاح', 'category' => $category]);
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return response()->json(['message' => 'لا يمكن حذف تصنيف يحتوي على منتجات'], 422);
        }

        $category->delete();

        return response()->json(['message' => 'تم حذف التصنيف بنجاح']);
    }
}
