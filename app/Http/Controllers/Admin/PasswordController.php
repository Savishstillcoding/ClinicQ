<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * "Reset a password" on the admin page: someone forgot their password, so the admin sets
 * a new one and tells them in person. ClinicQ sends no emails (the free plan has no mail
 * server), so this replaces a "Forgot password?" email link. Works for every account:
 * patients, staff and admins. Same rules as php artisan clinicq:reset-password.
 */
class PasswordController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        // Its own error bag, so a mistake here does not show up in the "Add staff" form.
        // Field names differ from the "Add staff" form (email, password), so a mistake here
        // does not refill that form, and vice versa.
        $data = $request->validateWithBag('reset', [
            'account_email' => ['required', 'email', 'exists:users,email'],
            'new_password' => ['required', Password::min(8)],
        ], [
            'account_email.required' => 'Please type the email they log in with.',
            'account_email.email' => 'Please type a real email address.',
            'account_email.exists' => 'No account uses that email. Check the spelling, or ask them which email they signed up with.',
            'new_password.required' => 'Please type the new password.',
        ]);

        $user = User::where('email', $data['account_email'])->firstOrFail();

        // The model hashes the password. A new remember token cancels every "Keep me logged in"
        // cookie, so a device that was remembered cannot walk back in with the old password.
        $user->forceFill(['password' => $data['new_password'], 'remember_token' => Str::random(60)])->save();

        // Log them out everywhere. If admins reset their own password, this page stays logged in.
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        return redirect()->route('admin.dashboard')
            ->with('status', "New password set for {$user->name} ({$user->email}). Tell them in person. They were logged out on their other devices.");
    }
}
