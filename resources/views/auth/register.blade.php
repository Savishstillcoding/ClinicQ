@extends('layouts.app', ['title' => 'Sign up'])

@section('content')
    <div class="wrap sheet">
        <h1 class="page-title">Create your account</h1>
        <p class="lead">You only do this once. Then you can book check-ups from your phone.</p>

        @include('partials.errors')

        <form method="POST" action="{{ route('register') }}" class="form" novalidate>
            @csrf

            <div class="field">
                <label for="name">Full name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required
                       @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name')<p class="field-error" id="name-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="phone">Mobile number</label>
                <p class="hint" id="phone-hint">11 digits, starting with 09. Example: 09171234567</p>
                <input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone') }}"
                       autocomplete="tel" maxlength="11" required
                       aria-describedby="phone-hint @error('phone') phone-error @enderror"
                       @error('phone') aria-invalid="true" @enderror>
                @error('phone')<p class="field-error" id="phone-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="password">Password</label>
                <p class="hint" id="password-hint">At least 8 characters.</p>
                <div class="password">
                    <input id="password" name="password" type="password" autocomplete="new-password" required
                           aria-describedby="password-hint @error('password') password-error @enderror"
                           @error('password') aria-invalid="true" @enderror>
                    <button type="button" class="password-toggle" data-toggle-password="password" aria-pressed="false">Show</button>
                </div>
                @error('password')<p class="field-error" id="password-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Type your password again</label>
                <div class="password">
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                    <button type="button" class="password-toggle" data-toggle-password="password_confirmation" aria-pressed="false">Show</button>
                </div>
            </div>

            <section class="privacy" id="privacy-summary" aria-labelledby="privacy-heading">
                <h2 id="privacy-heading">Your privacy</h2>
                <p>We collect only your name, mobile number, email, and your appointment details, so the clinic can
                   manage the line and remind you of your visits. We do not share them outside the clinic.
                   <a href="{{ route('privacy') }}" target="_blank" rel="noopener">Read the full notice</a> (opens in a new tab).</p>
            </section>

            <div class="field check">
                <input id="privacy" name="privacy" type="checkbox" value="1" @checked(old('privacy')) required
                       aria-describedby="privacy-summary @error('privacy') privacy-error @enderror"
                       @error('privacy') aria-invalid="true" @enderror>
                <label for="privacy">I have read the privacy notice and agree to it.</label>
            </div>
            @error('privacy')<p class="field-error" id="privacy-error">{{ $message }}</p>@enderror

            <button type="submit" class="button button-primary button-large button-full">Create account</button>
        </form>

        <p class="switch">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
    </div>
@endsection
