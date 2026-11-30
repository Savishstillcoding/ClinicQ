@extends('layouts.app', ['title' => 'Log in'])

@section('content')
    <div class="wrap sheet">
        <h1 class="page-title">Log in</h1>
        <p class="lead">See your appointments and your place in line.</p>

        @include('partials.errors')

        <form method="POST" action="{{ route('login') }}" class="form" novalidate>
            @csrf

            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="password">
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                    <button type="button" class="password-toggle" data-toggle-password="password" aria-pressed="false">Show</button>
                </div>
            </div>

            <div class="field check">
                <input id="remember" name="remember" type="checkbox" value="1">
                <label for="remember">Keep me logged in on this phone</label>
            </div>

            <button type="submit" class="button button-primary button-large button-full">Log in</button>
        </form>

        <p class="switch">No account yet? <a href="{{ route('register') }}">Create one</a></p>
    </div>
@endsection
