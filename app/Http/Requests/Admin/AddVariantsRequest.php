<?php

namespace App\Http\Requests\Admin;

use App\Support\Sizes;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddVariantsRequest extends FormRequest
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
            'sizes' => ['required', 'array', 'min:1', 'max:20'],
            'sizes.*' => ['string', 'distinct', Rule::in(Sizes::ALL)],
            // The stock the new sizes start with. Optional: empty means 0.
            'stock' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return [
            'sizes.required' => 'Choose at least one size.',
            'sizes.*.in' => 'That size is not in the allowed list.',
            'stock.integer' => 'The starting stock must be a whole number.',
        ];
    }
}
