<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductIndexRequest extends FormRequest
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
            'category'  => ['nullable', 'string', 'exists:categories,slug'],

            // attr is an array of arrays: attr[fabric][] = "denim".
            // "attr.*" is each group (an array) and "attr.*.*" is each value (a short string).
            'attr'      => ['nullable', 'array'],
            'attr.*'    => ['array'],
            'attr.*.*'  => ['string', 'max:50'],

            'color'     => ['nullable', 'array'],
            'color.*'   => ['string', 'max:50'],

            'size'      => ['nullable', 'array'],
            'size.*'    => ['string', 'max:20'],

            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],

            'on_sale'   => ['nullable', 'boolean'],

            // Rule::in(...) accepts only these four words, so nobody can inject their own sorting.
            'sort'      => ['nullable', Rule::in(['newest', 'price_asc', 'price_desc', 'best_selling'])],
        ];
    }
}
