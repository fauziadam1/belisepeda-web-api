<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'between:1900,'.(now()->year + 1)],
            'price' => ['required', 'numeric', 'min:1', 'max:9999999999999'],
            'stock' => ['required', 'integer', 'min:1', 'max:9999'],
            'condition' => ['required', 'in:new,used'],
            'status' => ['required', 'in:draft,active'],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['required', 'string', 'exists:categories,id', 'distinct'],
            'sub_category_ids' => ['nullable', 'array'],
            'sub_category_ids.*' => ['required', 'string', 'exists:sub_categories,id', 'distinct'],
            'images' => ['required', 'array', 'min:1', 'max:8'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $categoryIds = $this->input('category_ids', []);
            $subCategoryIds = $this->input('sub_category_ids', []);

            if (! is_array($categoryIds) || ! is_array($subCategoryIds) || $validator->errors()->has('category_ids')) {
                return;
            }

            foreach ($subCategoryIds as $subCategoryId) {
                $belongs = DB::table('category_sub_category')
                    ->where('sub_category_id', $subCategoryId)
                    ->whereIn('category_id', $categoryIds)
                    ->exists();

                if (! $belongs) {
                    $validator->errors()->add('sub_category_ids', 'Sub kategori harus sesuai dengan kategori yang dipilih.');
                    break;
                }
            }
        });
    }
}
