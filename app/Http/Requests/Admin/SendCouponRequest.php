<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendCouponRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    // Runs BEFORE the rules: tidy the code so "  gift10 " is saved as "GIFT10".
    // Customers can type it in any case, because ResolveCoupon turns what they type into capitals too.
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // The customer must exist and must not be an admin.
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('is_admin', false)],
            // Optional: leave it empty and the system generates one like GIFT-K7M2XQ9P.
            'code' => [
                'nullable',
                'string',
                'min:3',
                'max:10',
                'regex:/^[A-Z0-9_-]+$/', // capitals, digits, dash and underscore only (easy to type and to say out loud)
                Rule::unique('coupons', 'code'), // two coupons can never share a code
            ],
            'percent' => ['required', 'integer', 'between:1,100'],
            'max_discount' => ['nullable', 'numeric', 'min:1', 'max:999999.99'], // empty = no limit
            'min_subtotal' => ['nullable', 'numeric', 'min:0', 'max:999999.99'], // empty = no minimum
            'days' => ['required', 'integer', 'between:1,365'], // how long it stays valid
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Choose a customer.',
            'user_id.exists' => 'Choose a customer from the list.',
            'code.regex' => 'Use only letters, numbers, dashes and underscores.',
            'code.unique' => 'This code already exists. Choose another one.',
            'percent.between' => 'The discount must be between 1% and 100%.',
            'days.between' => 'A coupon can be valid for 1 to 365 days.',
        ];
    }
}
