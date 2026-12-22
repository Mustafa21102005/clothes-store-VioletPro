<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteSettingsRequest extends FormRequest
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
            // Footer contact details
            'contact_email' => ['required', 'email', 'max:120'],
            'contact_phone' => ['required', 'string', 'regex:/^[0-9+()\s-]{5,30}$/'], // digits, +, spaces, dashes, brackets
            'contact_address' => ['required', 'string', 'max:200'],
            'contact_hours' => ['required', 'string', 'max:100'],

            // Our history
            'history_title' => ['required', 'string', 'max:120'],
            'history_description' => ['required', 'string', 'max:2000'],
            // The photo: only these formats (no SVG, which can carry scripts), at most 1 MB. Optional: empty = keep the current one.
            'history_image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'remove_image' => ['boolean'],

            // The timeline. An empty list is allowed: the timeline is then hidden on the home page.
            'milestones' => ['nullable', 'array', 'max:8'],
            'milestones.*.year' => ['required', 'string', 'max:20'],
            'milestones.*.title' => ['required', 'string', 'max:60'],
            'milestones.*.text' => ['required', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'contact_phone.regex' => 'Use only numbers, spaces, dashes, brackets and a leading +.',
            'history_image.max' => 'The photo must be smaller than 1 MB.',
            'history_image.mimes' => 'The photo must be a JPG, PNG or WebP file.',
            'milestones.max' => 'A timeline can have at most 8 milestones.',
            'milestones.*.year.required' => 'Each milestone needs a year (or a word like "Today").',
            'milestones.*.title.required' => 'Each milestone needs a title.',
            'milestones.*.text.required' => 'Each milestone needs a short text.',
        ];
    }
}
