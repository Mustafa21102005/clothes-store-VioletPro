<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddressRequest;
use App\Models\Address;
use App\Models\AddressCategory;
use App\Models\User;
use App\Support\AddressPresenter;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AddressController extends Controller
{
    private const MAX_ADDRESSES = 10; // cap per customer

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('addresses/Index', [
            'addresses' => AddressPresenter::forUser($user),
            'categories' => AddressPresenter::categoriesFor($user),
            'max_addresses' => self::MAX_ADDRESSES,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AddressRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->addresses()->count() >= self::MAX_ADDRESSES) {
            throw ValidationException::withMessages([
                'line' => 'You can save up to ' . self::MAX_ADDRESSES . ' addresses. Delete one to add another.',
            ]);
        }

        try {
            DB::transaction(function () use ($request, $user) {
                $data = $request->validated();

                $makeDefault = ! $user->addresses()->exists() || (bool) ($data['is_default'] ?? false);

                if ($makeDefault) {
                    $user->addresses()->update(['is_default' => false]);
                }

                $user->addresses()->create([
                    ...$this->fields($data, $user),
                    'address_category_id' => $this->resolveCategory($user, $data),
                    'is_default'          => $makeDefault,
                ]);

                $this->rememberPhone($user, $data);
            });
        } catch (UniqueConstraintViolationException) {
            // The request check passed, but another request took the category a moment before us.
            // The database's unique index (user + category) stopped it: show the same friendly message.
            $this->categoryTaken();
        }

        return back();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AddressRequest $request, Address $address): RedirectResponse
    {
        $user = $request->user();
        abort_unless($address->user_id === $user->id, 404); // somebody else's address? Pretend it doesn't exist.

        try {
            DB::transaction(function () use ($request, $user, $address) {
                $data = $request->validated();
                $wantsDefault = (bool) ($data['is_default'] ?? false);

                if ($wantsDefault) {
                    $user->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
                }

                $address->update([
                    ...$this->fields($data, $user),
                    'address_category_id' => $this->resolveCategory($user, $data),
                    'is_default' => $address->is_default || $wantsDefault,
                ]);

                $this->rememberPhone($user, $data);
            });
        } catch (UniqueConstraintViolationException) {
            $this->categoryTaken();
        }

        return back();
    }

    /**
     * Make the specified resource in storage the default.
     */
    public function makeDefault(Request $request, Address $address): RedirectResponse
    {
        $user = $request->user();
        abort_unless($address->user_id === $user->id, 404);

        DB::transaction(function () use ($user, $address) {
            $user->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return back();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Address $address): RedirectResponse
    {
        $user = $request->user();
        abort_unless($address->user_id === $user->id, 404);

        DB::transaction(function () use ($user, $address) {
            $wasDefault = $address->is_default;
            $address->delete();

            // If the default was deleted, promote the newest remaining address so a default always exists.
            if ($wasDefault) {
                $user->addresses()->latest('id')->first()?->update(['is_default' => true]);
            }
        });

        return back();
    }

    // The columns that go straight into the address row. except() drops the form-only fields.
    // The recipient is the customer's own account name: the form no longer asks for it.
    private function fields(array $data, User $user): array
    {
        return [
            ...collect($data)->except(['address_category_id', 'new_category', 'is_default', 'save_phone'])->all(),
            'recipient_name' => $user->name,
        ];
    }

    // "Save this number to my account": the first number a customer types is kept on their account, so the next
    // addresses can offer it as a choice. It only fills an EMPTY account number and never overwrites one.
    // forceFill() because the phone is not in the User model's #[Fillable] list (and doesn't need to be).
    private function rememberPhone(User $user, array $data): void
    {
        if (($data['save_phone'] ?? false) && ! $user->phone) {
            $user->forceFill(['phone' => $data['phone']])->save();
        }
    }

    // Turns the form's category choice into a category id: the typed new name wins, otherwise the picked id.
    private function resolveCategory(User $user, array $data): int
    {
        $name = trim((string) ($data['new_category'] ?? ''));

        if ($name === '') {
            return (int) $data['address_category_id'];
        }

        $existing = AddressCategory::availableTo($user)->where('name', $name)->first();

        return ($existing ?? AddressCategory::create(['user_id' => $user->id, 'name' => $name]))->id;
    }

    // One address per category: the message shown under the category in the form.
    private function categoryTaken(): never
    {
        throw ValidationException::withMessages([
            'address_category_id' => 'You already have an address in this category. Edit that one, or choose another category.',
        ]);
    }
}
