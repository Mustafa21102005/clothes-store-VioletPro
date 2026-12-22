<?php

namespace App\Http\Requests\Admin;

use App\Models\Attribute;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApplySeasonPresetRequest extends FormRequest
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
        // The season slugs that really exist, read from the database when the rules are built.
        $valid = Attribute::where('slug', 'season')->firstOrFail()->values()->pluck('slug');

        return [
            'active' => ['required', 'array'],
            'active.*' => ['string', Rule::in($valid)],
        ];
    }
}
