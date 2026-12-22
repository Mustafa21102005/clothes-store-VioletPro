<?php

use App\Mail\AbandonedCartReminder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Support\Store;

beforeEach(function () {
    Mail::fake();

    config([
        'store.abandoned_cart.after_hours' => 24,
        'store.abandoned_cart.max_age_days' => 7,
    ]);
});

it('sends one reminder for a cart left alone for a day, and never a second one', function () {
    $user = Store::customer();
    $cart = Store::cart($user, idleHours: 48);
    $before = $cart->updated_at;

    $this->artisan('carts:remind')->assertSuccessful();

    Mail::assertQueued(AbandonedCartReminder::class, fn($mail) => $mail->hasTo($user->email));

    $cart->refresh();
    // The reminder is recorded WITHOUT touching updated_at, otherwise the next run would think the customer came back.
    expect($cart->reminder_sent_at)->not->toBeNull()
        ->and($cart->updated_at->equalTo($before))->toBeTrue();

    $this->artisan('carts:remind');
    Mail::assertQueued(AbandonedCartReminder::class, 1);
});

it('reminds again after the customer changed the cart since the last reminder', function () {
    $cart = Store::cart(Store::customer(), idleHours: 48);

    DB::table('carts')->where('id', $cart->id)->update([
        'reminder_sent_at' => now()->subDays(5), // reminded 5 days ago, cart changed 2 days ago: a new abandonment
        'updated_at' => now()->subDays(2),
    ]);

    $this->artisan('carts:remind');

    Mail::assertQueued(AbandonedCartReminder::class, 1);
});

it('leaves recent, ancient, guest and empty carts alone', function () {
    Store::cart(Store::customer(), idleHours: 3); // too recent
    Store::cart(Store::customer(), idleHours: 8 * 24); // older than 7 days
    Store::cart(null, idleHours: 48); // a guest has no email address
    Store::cart(Store::customer(), idleHours: 48, withItem: false); // nothing in it

    $this->artisan('carts:remind');

    Mail::assertNothingQueued();
});

it('skips customers who unsubscribed', function () {
    $user = Store::customer();
    $user->forceFill(['cart_reminders_opted_out_at' => now()])->save();
    Store::cart($user, idleHours: 48);

    $this->artisan('carts:remind');

    Mail::assertNothingQueued();
});

it('skips carts whose items can no longer be bought', function () {
    Store::cart(Store::customer(), 48, variant: Store::variant(['stock' => 0])); // sold out
    Store::cart(Store::customer(), 48, variant: Store::variant([], ['is_active' => false])); // hidden product

    $this->artisan('carts:remind');

    Mail::assertNothingQueued();
});

it('sends nothing in a dry run', function () {
    $cart = Store::cart(Store::customer(), idleHours: 48);

    $this->artisan('carts:remind', ['--dry' => true])->assertSuccessful();

    Mail::assertNothingQueued();
    expect($cart->fresh()->reminder_sent_at)->toBeNull();
});

it('unsubscribes a customer through the signed link', function () {
    $user = Store::customer();

    $this->get(URL::signedRoute('cart-reminders.unsubscribe', ['user' => $user->id]))->assertRedirect('/');

    expect($user->fresh()->cart_reminders_opted_out_at)->not->toBeNull();
});

it('refuses an unsigned or tampered unsubscribe link', function () {
    $alice = Store::customer();
    $bob = Store::customer();

    // no signature at all
    $this->get(route('cart-reminders.unsubscribe', $alice))->assertForbidden();

    // Alice's valid link with Bob's id swapped in
    $signed = URL::signedRoute('cart-reminders.unsubscribe', ['user' => $alice->id]);
    $tampered = str_replace("/unsubscribe/{$alice->id}?", "/unsubscribe/{$bob->id}?", $signed);
    $this->get($tampered)->assertForbidden();

    expect($alice->fresh()->cart_reminders_opted_out_at)->toBeNull()
        ->and($bob->fresh()->cart_reminders_opted_out_at)->toBeNull();
});
