<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UploadColorImagesRequest extends FormRequest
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
            'images' => ['required', 'array', 'min:1', 'max:10'], // between 1 and 10 files per upload
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ];
    }

    public function messages(): array
    {
        return [
            'images.required' => 'Choose at least one photo.',
            'images.max' => 'You can upload up to 10 photos at once.',
            'images.*.image' => 'Each file must be an image (JPG, PNG or WebP).',
            'images.*.mimes' => 'Each file must be a JPG, PNG or WebP image.',
            'images.*.max' => 'Each photo can be at most 1 MB.',
            'images.*.uploaded' => 'A photo could not be uploaded. It may be larger than the server allows.',
        ];
    }
}
