<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    public function rules(): array
    {
        // On the edit route {category} is the category being edited. On the create route it is null.
        /** @var Category|null $category */
        $category = $this->route('category');

        // A category can't be its own parent.
        $parentRules = ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('parent_id')];

        if ($category) {
            $parentRules[] = Rule::notIn([$category->id]);
        }

        // The store has two levels only (main category -> sub-category), so a category that already
        // has sub-categories can't become a sub-category itself. (Closure rules skip null, which is fine.)
        $parentRules[] = function (string $attribute, mixed $value, Closure $fail) use ($category) {
            if ($category && $category->children()->exists()) {
                $fail('This category has sub-categories, so it can only be a main category.');
            }
        };

        return [
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('categories', 'name')->ignore($category?->id),
            ],
            'parent_id' => $parentRules,
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'A category with this name already exists. Names must be different, even under another parent (for example "Men\'s Shirts").',
            'parent_id.exists' => 'Choose a main category as the parent.',
            'parent_id.not_in' => 'A category can\'t be its own parent.',
        ];
    }
}
