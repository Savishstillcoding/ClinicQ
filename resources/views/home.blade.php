@extends('layouts.app')

@section('content')
    <section class="wrap intro">
        <div class="intro-text">
            <h1 class="display">Pick a day. Get your number. Wait at home.</h1>
            <p class="lead">Book your check-up at the health center from your phone. On the day, you can see which number is being served, so you only come in when it is almost your turn.</p>

            <div class="actions">
                @auth
                    <a class="button button-primary button-large" href="{{ auth()->user()->homeRoute() }}">Go to my page</a>
                @else
                    <a class="button button-primary button-large" href="{{ route('register') }}">Create an account</a>
                    <a class="button button-secondary button-large" href="{{ route('login') }}">Log in</a>
                @endauth
            </div>
        </div>

        @php
            // Example only: circle the next weekday two days from now.
            $example = now()->addDays(2);
            if ($example->isSunday()) { $example->addDay(); }
        @endphp
        <x-month-calendar class="intro-calendar" :month="$example" :circled="[$example->toDateString() => 'example check-up day']">
            Example: a check-up booked for {{ $example->format('l, F j') }}.
        </x-month-calendar>
    </section>

    <section class="wrap band-section" aria-labelledby="how">
        <h2 id="how" class="section-heading">How it works</h2>
        <ol class="steps">
            <li>
                <span class="step-mark step-mark-day" aria-hidden="true">
                    2
                    <svg class="calendar-ring" viewBox="0 0 60 60" preserveAspectRatio="none" focusable="false"><path d="M47 8C36 1 12 3 5 20c-6 15 2 33 24 35 19 2 29-10 28-26C56 15 46 5 30 4 22 4 15 7 11 11" pathLength="100"/></svg>
                </span>
                <div>
                    <h3>Book a day and time</h3>
                    <p>Choose a free time, then tell the nurse in your own words how you feel. You check everything before you confirm.</p>
                </div>
            </li>
            <li>
                <span class="step-mark step-mark-stub" aria-hidden="true"><span>012</span><small>Your no.</small></span>
                <div>
                    <h3>Get your number</h3>
                    <p>On the day, you get a queue number. There is one line for everyone, in order.</p>
                </div>
            </li>
            <li>
                <span class="step-mark step-mark-board" aria-hidden="true"><span data-roll-from="7" data-roll-to="9" data-roll-pad="3">009</span><small>Now serving</small></span>
                <div>
                    <h3>Come in when it is almost your turn</h3>
                    <p>Watch the number being served on your phone or on the clinic TV. We remind you the day before.</p>
                </div>
            </li>
        </ol>
        <p class="fine-print">We keep only what the clinic needs: your name, mobile number, email, and appointments. <a href="{{ route('privacy') }}">Read the privacy notice</a>.</p>
    </section>
@endsection
