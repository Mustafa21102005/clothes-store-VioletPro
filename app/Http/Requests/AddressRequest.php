<?php

namespace App\Http\Requests;

use App\Models\Address;
use App\Models\AddressCategory;
use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddressRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    // Runs BEFORE the rules. Tidy the text so "Riyadh ", "riyadh" and "Riyadh  " are compared as the same thing:
    // trim the ends and squeeze repeated spaces into one. (MySQL already ignores upper/lower case when comparing.)
    protected function prepareForValidation(): void
    {
        $clean = function (mixed $value) {
            if (! is_string($value)) {
                return $value;
            }

            $value = trim(preg_replace('/\s+/u', ' ', $value));

            return $value === '' ? null : $value; // nothing left = nothing sent
        };

        $this->merge([
            'phone' => Phone::normalize($this->input('phone')), // saved as 05XXXXXXXX
            'city' => $clean($this->input('city')),
            'district' => $clean($this->input('district')),
            'line' => $clean($this->input('line')),
            'postal_code' => $clean($this->input('postal_code')),
            'new_category' => $clean($this->input('new_category')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     * (There is no recipient_name any more: the controller uses the customer's account name.)
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            // Either pick an existing category or type a new name: at least one is required.
            'address_category_id' => [
                'nullable',
                'integer',
                'required_without:new_category',
                Rule::exists('address_categories', 'id')->where(
                    fn($query) => $query->whereNull('user_id')->orWhere('user_id', $userId)
                ),
                // One address per category: refuse a category the customer already has an address in.
                function (string $attribute, mixed $value, Closure $fail) {
                    if ($this->categoryIsTaken((int) $value)) {
                        $fail($this->takenMessage());
                    }
                },
            ],
            'new_category' => [
                'nullable',
                'string',
                'max:40',
                'required_without:address_category_id',
                // Typing a NEW name is not a way around the rule: if the name is the same as a category the customer
                // can already see (Home, Work, or one of their own) AND they already have an address in it, refuse.
                function (string $attribute, mixed $value, Closure $fail) use ($userId) {
                    $category = AddressCategory::query()
                        ->where('name', $value) // MySQL compares ignoring upper/lower case, like the unique index
                        ->where(fn($query) => $query->whereNull('user_id')->orWhere('user_id', $userId))
                        ->first();

                    if ($category && $this->categoryIsTaken($category->id)) {
                        $fail($this->takenMessage());
                    }
                },
            ],
            // Saudi mobile numbers: 05XXXXXXXX, 5XXXXXXXX, 9665XXXXXXXX or +9665XXXXXXXX.
            'phone' => ['required', 'string', 'regex:' . Phone::PATTERN],
            // "Save this number to my account": only used when the account has no number yet.
            'save_phone' => ['boolean'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'line' => [
                'required',
                'string',
                'max:255',
                // The same place can't be saved under two categories (Home and Work can't be the same address).
                function (string $attribute, mixed $value, Closure $fail) {
                    $same = $this->sameAddress();

                    if ($same) {
                        $fail("This address is already saved as {$same->category->name}. Each category needs a different address.");
                    }
                },
            ],
            'postal_code' => ['nullable', 'string', 'regex:/^\d{5}$/'],   // Saudi postal codes have 5 digits
            'is_default' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'address_category_id.required_without' => 'Choose a category or create a new one.',
            'new_category.required_without' => 'Type a name for the new category.',
            'phone.regex' => 'Enter a valid Saudi mobile number, like 0501234567.',
            'postal_code.regex' => 'The postal code must be 5 digits.',
        ];
    }

    // The address being edited (a model on the edit route, null when adding).
    private function editing(): ?Address
    {
        $address = $this->route('address');

        return $address instanceof Address ? $address : null;
    }

    // Does this customer already have an address in this category?
    // When EDITING, the address being edited doesn't count against itself, so saving it with its own category works.
    private function categoryIsTaken(int $categoryId): bool
    {
        return Address::query()
            ->where('user_id', $this->user()->id)
            ->where('address_category_id', $categoryId)
            ->when($this->editing(), fn($query, $address) => $query->whereKeyNot($address->id))
            ->exists();
    }

    // Does the customer already have the SAME place saved (in another category)? Same city and same street and
    // building, and a postal code that matches. If either side has no postal code, it can't tell the places apart,
    // so the same city and street count as the same address (otherwise leaving the postal code empty would be a loophole).
    // The address being edited is left out, so saving it unchanged works.
    private function sameAddress(): ?Address
    {
        $postal = $this->input('postal_code');

        return Address::query()
            ->with('category')
            ->where('user_id', $this->user()->id)
            ->where('city', $this->input('city'))
            ->where('line', $this->input('line'))
            ->when($postal, fn($query) => $query->where(
                fn($q) => $q->whereNull('postal_code')->orWhere('postal_code', $postal)
            ))
            ->when($this->editing(), fn($query, $address) => $query->whereKeyNot($address->id))
            ->first();
    }

    private function takenMessage(): string
    {
        return 'You already have an address in this category. Edit that one, or choose another category.';
    }
}
