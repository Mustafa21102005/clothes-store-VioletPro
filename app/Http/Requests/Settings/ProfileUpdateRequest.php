<?php

namespace App\Http\Requests\Settings;

use App\Concerns\ProfileValidationRules;
use App\Support\Phone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    // Runs BEFORE the rules: "+966 50 123 4567" is saved as "0501234567", and an empty box becomes null.
    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => Phone::normalize($this->input('phone'))]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules($this->user()->id),
            'phone' => ['nullable', 'string', 'regex:' . Phone::PATTERN],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid Saudi mobile number, like 0501234567.',
        ];
    }
}
