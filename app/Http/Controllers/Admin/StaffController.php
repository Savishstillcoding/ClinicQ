<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * The admin page: who can run the line, and how the clinic is set up.
 *
 * "Remove" never deletes an account. It takes staff access away and turns the
 * account back into a patient account, so nothing they did (or booked) is lost
 * and they can no longer open the staff screens.
 */
class StaffController extends Controller
{
    public function index(): View
    {
        $team = User::whereIn('role', [Role::Staff, Role::Admin])
            ->orderByRaw('role = ? desc', [Role::Admin->value])
            ->orderBy('name')
            ->get();

        return view('admin.dashboard', [
            'team' => $team,
            'hours' => config('clinic'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in([Role::Staff->value, Role::Admin->value])],
            'password' => ['required', Password::min(8)],
        ], [
            'name.required' => 'Please type their full name.',
            'email.required' => 'Please type their email address.',
            'email.email' => 'Please type a real email address.',
            'email.unique' => 'That email already has an account. Use a different email, or ask them which one they signed up with.',
            'password.required' => 'Please set a first password for them.',
        ]);

        // role is not fillable on purpose, so it is set here explicitly.
        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->forceFill(['role' => Role::from($data['role']), 'email_verified_at' => now()])->save();

        return redirect()->route('admin.dashboard')
            ->with('status', "Added {$user->name} as {$user->role->label()}. Give them their email and the password you set, and they can log in now.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('admin.dashboard')->with('error', 'You cannot remove your own access. Ask another admin to do it.');
        }

        if ($user->isPatient()) {
            abort(404);
        }

        $user->forceFill(['role' => Role::Patient])->save();

        // Log them out everywhere, so an open staff page stops working right away.
        DB::table('sessions')->where('user_id', $user->id)->delete();

        return redirect()->route('admin.dashboard')
            ->with('status', "{$user->name} can no longer open the staff screens. Their account is now a patient account.");
    }
}
