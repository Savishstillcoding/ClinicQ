<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#00843d">
    <title>{{ isset($title) ? $title.' · ' : '' }}ClinicQ</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('fonts/archivo-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=21">
</head>
<body class="{{ $bodyClass ?? '' }}">
    <a class="skip-link" href="#main">Skip to main content</a>

    @if (config('app.fake_date') && app()->environment('local') && \Illuminate\Support\Carbon::hasTestNow())
        {{-- Reminder that APP_FAKE_DATE is on (local only), so nobody forgets to turn it off. --}}
        <p class="pretend-date" role="status">
            Pretend date: ClinicQ thinks today is <strong>{{ today()->format('l, F j, Y') }}</strong>.
            Remove APP_FAKE_DATE from .env to use the real date.
        </p>
    @endif

    <header class="masthead">
        <div class="wrap masthead-row">
            <a class="brand" href="{{ auth()->check() ? auth()->user()->homeRoute() : route('home') }}">
                <span class="brand-name">ClinicQ</span>
                <span class="brand-sub">Outpatient check-ups</span>
            </a>

            <nav class="masthead-nav" aria-label="Account">
                @auth
                    <span class="masthead-user">
                        {{ \Illuminate\Support\Str::words(auth()->user()->name, 1, '') }}
                        <span class="masthead-role">{{ auth()->user()->role->label() }}</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="button button-on-band">Log out</button>
                    </form>
                @else
                    <a class="masthead-link" href="{{ route('login') }}">Log in</a>
                    <a class="button button-on-band button-on-band-solid" href="{{ route('register') }}">Sign up</a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="main" tabindex="-1">
        @if (session('status'))
            <div class="wrap">
                <p class="notice notice-success" role="status">{{ session('status') }}</p>
            </div>
        @endif
        @if (session('error'))
            <div class="wrap">
                <p class="notice notice-error" role="alert">{{ session('error') }}</p>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="colophon">
        <div class="wrap colophon-row">
            <span>ClinicQ · one line for everyone at the health center</span>
            <a href="{{ route('privacy') }}" data-privacy-open>Privacy notice</a>
        </div>
    </footer>

    @unless (request()->routeIs('privacy'))
        {{-- Privacy notice pop-up. app.js opens it on a guest's first visit (until they press
             "I understand") and when the footer link is clicked. Without JavaScript it stays
             hidden and the footer link goes to the /privacy page instead. --}}
        <dialog class="privacy-dialog" id="privacy-dialog" aria-labelledby="privacy-dialog-title"
                @guest data-privacy-first-visit @endguest>
            <div class="privacy-dialog-body">
                <h2 class="privacy-dialog-title" id="privacy-dialog-title">Your privacy</h2>
                <p class="lead">ClinicQ follows the Data Privacy Act of 2012 (Republic Act No. 10173).</p>
                <div class="reading">
                    @include('partials.privacy-text')
                </div>
            </div>
            <form method="dialog" class="privacy-dialog-actions">
                <button type="submit" class="button button-primary" value="accept" autofocus>I understand</button>
                <a href="{{ route('privacy') }}">Open as a full page</a>
            </form>
        </dialog>
    @endunless

    <script src="{{ asset('js/app.js') }}?v=21" defer></script>
</body>
</html>
