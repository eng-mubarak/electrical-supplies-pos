<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // الصلاحية تُتحقق عبر middleware في الـ route
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:100|unique:products,sku',
            'barcode' => 'nullable|string|max:100|unique:products,barcode',
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'unit_id' => 'required|exists:units,id',
            'description' => 'nullable|string',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'quantity' => 'nullable|numeric|min:0',
            'min_quantity' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم المنتج مطلوب',
            'sku.required' => 'كود المنتج (SKU) مطلوب',
            'sku.unique' => 'كود المنتج مستخدم من قبل',
            'barcode.unique' => 'الباركود مستخدم من قبل منتج آخر',
            'unit_id.required' => 'وحدة البيع مطلوبة',
            'purchase_price.required' => 'سعر الشراء مطلوب',
            'sale_price.required' => 'سعر البيع مطلوب',
        ];
    }
}
