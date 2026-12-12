<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * "My details": a patient changes their own name and mobile number, or their password.
 * The email is the log-in, so it stays as it is.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('patient.profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^09\d{9}$/'],
        ], [
            'name.required' => 'Please type your full name.',
            'phone.regex' => 'Enter an 11-digit mobile number that starts with 09, for example 09171234567.',
        ]);

        // Only these two fields are saved, so nothing else (role, email) can be changed from here.
        $request->user()->forceFill($data)->save();

        return redirect()->route('patient.profile')->with('status', 'Saved your details.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        // Asking for the current password stops someone at an unlocked phone from taking over the account.
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)],
        ], [
            'current_password.required' => 'Please type your current password.',
            'current_password.current_password' => 'That is not your current password.',
            'password.different' => 'Please choose a password you have not used just now.',
        ]);

        $user = $request->user();
        // The password is hashed by the model's cast. A new remember token cancels every "Keep me
        // logged in" cookie, so a phone that was remembered cannot walk back in with the old password.
        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();

        // Log them out on every other phone or computer; this one stays logged in.
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        return redirect()->route('patient.profile')->with('status', 'Your password is changed. Other devices were logged out.');
    }
}
