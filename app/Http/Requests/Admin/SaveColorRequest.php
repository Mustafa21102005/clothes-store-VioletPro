<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveColorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    // Runs BEFORE validation: store the hex in lowercase, so "#C98A70" and "#c98a70" are the same color.
    protected function prepareForValidation(): void
    {
        if (is_string($this->hex)) {
            $this->merge(['hex' => strtolower($this->hex)]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $product = $this->route('product'); // the product from the URL
        $color = $this->route('color'); // null when adding, the color when editing

        return [
            // The name must be unique inside THIS product (two products can both have "Black").
            // ignore($color) lets a color keep its own name when you save it again.
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('product_colors', 'name')->where('product_id', $product->id)->ignore($color),
            ],

            // Exactly a "#" followed by six hex digits, like #c98a70.
            'hex' => ['required', 'string', 'regex:/^#[0-9a-f]{6}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'This product already has a color with that name.',
            'hex.regex' => 'Use a color like #c98a70 (a # and six letters or digits).',
        ];
    }
}
