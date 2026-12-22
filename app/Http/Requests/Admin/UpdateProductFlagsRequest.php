<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProductFlagsRequest extends FormRequest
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
        return [
            // Each flag is required only when the other one is missing, so the request must contain AT LEAST one.
            'is_best_seller' => ['required_without:is_active', 'boolean'],
            'is_active' => ['required_without:is_best_seller', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $product = $this->route('product');

            if ($this->boolean('is_active') && ! $product->variants()->exists()) {
                $validator->errors()->add('is_active', 'Add at least one color with a size before making this product visible.');
            }
        });
    }
}
