<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class CartReminderUnsubscribeController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(User $user): RedirectResponse
    {
        // forceFill skips the "fillable" list, so we don't have to edit your User model for one column.
        $user->forceFill(['cart_reminders_opted_out_at' => now()])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Done! You will no longer get cart reminder emails.',
        ]);

        return redirect('/');
    }
}
