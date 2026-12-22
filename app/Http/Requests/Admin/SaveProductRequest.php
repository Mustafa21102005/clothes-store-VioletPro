<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // null when creating, the Product being edited when updating. This is needed for the slug rule below.
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:255'],

            // The address part of the product's URL. Lowercase words joined by dashes, and unique.
            // ->ignore($product) lets a product keep ITS OWN slug when saving. (Soft-deleted products still count
            // as "taken", because the database's unique index includes them.)
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('products', 'slug')->ignore($product),
            ],

            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'description' => ['nullable', 'string', 'max:5000'],

            'base_price' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            // lt:base_price = "less than the base_price field", so the sale price must really be a discount.
            'discount_price' => ['nullable', 'numeric', 'min:0.01', 'lt:base_price'],

            'is_best_seller' => ['boolean'],
            'is_active' => ['boolean'],

            // The ids of every checked fabric/fit/season/occasion value. distinct = no repeats.
            'attribute_values' => ['array'],
            'attribute_values.*' => ['integer', 'distinct', Rule::exists('attribute_values', 'id')],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'Use only lowercase letters, numbers and dashes, like "slim-fit-jeans".',
            'slug.unique' => 'Another product already uses this web address.',
            'discount_price.lt' => 'The sale price must be lower than the normal price.',
            'category_id.required' => 'Please choose a category.',
        ];
    }

    // An extra check that doesn't fit in the rules array: a product can only go live once it has something to buy.
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $product = $this->route('product');

            if ($this->boolean('is_active') && $product && ! $product->variants()->exists()) {
                $validator->errors()->add('is_active', 'Add at least one color with a size before making this product visible.');
            }
        });
    }
}
