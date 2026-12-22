<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FeaturePromoRequest extends FormRequest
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
            'is_featured' => ['required', 'boolean'], // true = show on the home page, false = take it off
            'banner_title' => ['nullable', 'string', 'max:60'], // empty = a default headline
            'banner_text' => ['nullable', 'string', 'max:140'], // empty = a default sentence
        ];
    }
}
