<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // route('product') يعيد موديل Product مع Route Model Binding، فنأخذ الـ id فقط
        $product = $this->route('product');
        $productId = $product instanceof \App\Models\Product ? $product->id : $product;

        return [
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:100|unique:products,sku,'.$productId,
            'barcode' => 'nullable|string|max:100|unique:products,barcode,'.$productId,
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'unit_id' => 'required|exists:units,id',
            'description' => 'nullable|string',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'min_quantity' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ];
    }
}
