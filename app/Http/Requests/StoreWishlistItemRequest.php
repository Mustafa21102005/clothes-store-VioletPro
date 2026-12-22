<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWishlistItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // The product must exist, be active, and not be soft-deleted (deleted_at must be empty).
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
        ];
    }
}
