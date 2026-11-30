<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Patient sign-up. Staff and admin accounts are never created here.
 */
class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^09\d{9}$/'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'privacy' => ['accepted'],
        ], [
            'phone.regex' => 'Enter an 11-digit mobile number that starts with 09, for example 09171234567.',
            'privacy.accepted' => 'Please read and accept the privacy notice to continue.',
        ]);

        // Only the listed fields are saved. role is not fillable, so it stays "patient"
        // even if someone adds role=admin to the form.
        $user = User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'password' => $data['password'],   // hashed by the model's cast
            'privacy_accepted_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect($user->homeRoute())->with('status', 'Welcome to ClinicQ, '.$user->name.'!');
    }
}
