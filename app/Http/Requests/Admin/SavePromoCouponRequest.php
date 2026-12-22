<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePromoCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    // Runs BEFORE the rules: tidy the code so "  john10 " is saved as "JOHN10".
    // Customers can type it in any case, because ResolveCoupon turns what they type into capitals too.
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'min:3',
                'max:10',
                'regex:/^[A-Z0-9_-]+$/', // capitals, digits, dash and underscore only (easy to type and to say out loud)
                Rule::unique('coupons', 'code'),
            ],
            'percent' => ['required', 'integer', 'between:1,100'],
            'max_discount' => ['nullable', 'numeric', 'min:1', 'max:999999.99'], // empty = no limit
            'min_subtotal' => ['nullable', 'numeric', 'min:0', 'max:999999.99'], // empty = no minimum
            'expires_at' => ['nullable', 'date', 'after_or_equal:today'], // empty = never expires
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:10000000'], // empty = unlimited
            'once_per_customer' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Use only capital letters, numbers, dashes and underscores.',
            'code.unique' => 'This code already exists. Choose another one.',
            'percent.between' => 'The discount must be between 1% and 100%.',
            'expires_at.after_or_equal' => 'The end date can\'t be in the past.',
            'max_uses.min' => 'The limit must be at least 1. Leave it empty for unlimited.',
        ];
    }
}
