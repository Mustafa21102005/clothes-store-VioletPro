<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCouponTierRequest extends FormRequest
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
        $tier = $this->route('tier'); // null when adding, the tier when editing

        return [
            // Two tiers can't start at the same amount. ignore($tier) lets a tier keep its own amount when saved again.
            'min_subtotal' => [
                'required',
                'numeric',
                'min:1',
                'max:999999.99',
                Rule::unique('coupon_tiers', 'min_subtotal')->ignore($tier)
            ],
            'percent' => ['required', 'integer', 'between:1,100'],
            'max_discount' => ['nullable', 'numeric', 'min:1', 'max:999999.99'],
        ];
    }

    public function messages(): array
    {
        return [
            'min_subtotal.unique' => 'There is already a tier that starts at this amount.',
        ];
    }
}
