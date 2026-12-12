@extends('layouts.app', ['title' => 'My details'])

@section('content')
    <div class="wrap sheet">
        <h1 class="page-title">My details</h1>
        <p class="lead">Change your name or mobile number, or choose a new password.</p>

        <section aria-labelledby="details-heading">
            <h2 id="details-heading" class="section-heading">Name and mobile number</h2>
            @include('partials.errors')

            <form method="POST" action="{{ route('patient.profile.update') }}" class="form" novalidate>
                @csrf

                <div class="field">
                    <label for="name">Full name</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" autocomplete="name" maxlength="100" required
                           @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name')<p class="field-error" id="name-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="phone">Mobile number</label>
                    <p class="hint" id="phone-hint">11 digits, starting with 09. Example: 09171234567</p>
                    <input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone', $user->phone) }}"
                           autocomplete="tel" maxlength="11" required
                           aria-describedby="phone-hint @error('phone') phone-error @enderror"
                           @error('phone') aria-invalid="true" @enderror>
                    @error('phone')<p class="field-error" id="phone-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <p><strong>Email</strong></p>
                    <p>{{ $user->email }}</p>
                    <p class="hint">This is what you log in with, so it cannot be changed here.</p>
                </div>

                <button type="submit" class="button button-primary button-large button-full">Save my details</button>
            </form>
        </section>

        <section aria-labelledby="password-heading">
            <h2 id="password-heading" class="section-heading">Change my password</h2>

            @if ($errors->password->any())
                <div class="notice notice-error" role="alert" tabindex="-1" id="form-errors">
                    <p><strong>Please fix {{ $errors->password->count() === 1 ? 'this' : 'these '.$errors->password->count().' things' }}:</strong></p>
                    <ul>
                        @foreach ($errors->password->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('patient.profile.password') }}" class="form" novalidate>
                @csrf

                <div class="field">
                    <label for="current_password">Your current password</label>
                    <div class="password">
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required
                               @error('current_password', 'password') aria-invalid="true" aria-describedby="current-password-error" @enderror>
                        <button type="button" class="password-toggle" data-toggle-password="current_password" aria-pressed="false">Show</button>
                    </div>
                    @error('current_password', 'password')<p class="field-error" id="current-password-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="new_password">New password</label>
                    <p class="hint" id="new-password-hint">At least 8 characters.</p>
                    <div class="password">
                        <input id="new_password" name="password" type="password" autocomplete="new-password" required
                               aria-describedby="new-password-hint @error('password', 'password') new-password-error @enderror"
                               @error('password', 'password') aria-invalid="true" @enderror>
                        <button type="button" class="password-toggle" data-toggle-password="new_password" aria-pressed="false">Show</button>
                    </div>
                    @error('password', 'password')<p class="field-error" id="new-password-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Type the new password again</label>
                    <div class="password">
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                        <button type="button" class="password-toggle" data-toggle-password="password_confirmation" aria-pressed="false">Show</button>
                    </div>
                </div>

                <button type="submit" class="button button-secondary button-large button-full">Change my password</button>
                <p class="fine-print">Changing your password logs you out on your other phones and computers.</p>
            </form>
        </section>

        <p class="switch"><a href="{{ route('patient.dashboard') }}">Back to my page</a></p>
    </div>
@endsection
