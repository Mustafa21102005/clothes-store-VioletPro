<?php

namespace App\Http\Requests\Admin;

use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAttributeValueRequest extends FormRequest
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
        // Adding:  the route has {attribute}      -> the group the new value goes into.
        // Renaming: the route has {attributeValue} -> the value being changed (its group is on the value).
        /** @var Attribute|null $attribute */
        $attribute = $this->route('attribute');

        /** @var AttributeValue|null $value */
        $value = $this->route('attributeValue');

        $attributeId = $attribute?->id ?? $value?->attribute_id;

        return [
            'value' => [
                'required',
                'string',
                'max:50',
                // No two values with the same name inside ONE group ("Cotton" twice in Fabric), but "Casual" in two different groups would be fine. ignore() lets a value keep its own name when renamed.
                Rule::unique('attribute_values', 'value')
                    ->where('attribute_id', $attributeId)
                    ->ignore($value?->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'value.unique' => 'This group already has a value with that name.',
        ];
    }
}
