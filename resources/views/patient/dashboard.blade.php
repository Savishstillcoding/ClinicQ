@extends('layouts.app', ['title' => 'My page'])

@section('content')
    <div class="wrap patient">
        <h1 class="page-title">Hello, {{ \Illuminate\Support\Str::words(auth()->user()->name, 1, '') }}</h1>
        <x-month-calendar :month="now()" class="patient-calendar">
            Your booked days will be circled in red.
        </x-month-calendar>

        <section class="ticket" aria-labelledby="ticket-heading">
            <h2 id="ticket-heading" class="visually-hidden">Today's line</h2>
            <div class="ticket-cell">
                <span class="ticket-label">Now serving</span>
                <span class="ticket-number is-empty">None yet</span>
            </div>
            <div class="ticket-cell ticket-cell-you">
                <span class="ticket-label">Your number</span>
                <span class="ticket-number is-empty">None yet</span>
            </div>
            <p class="ticket-note">You get a number when you arrive at the clinic on your booked day.</p>
        </section>

        <button type="button" class="button button-primary button-large button-full" disabled aria-describedby="book-note">Book a check-up</button>
        <p class="fine-print" id="book-note">Not available yet. Booking opens in the next update.</p>

        <section aria-labelledby="appointments-heading">
            <h2 id="appointments-heading" class="section-heading">My appointments</h2>
            <p class="empty">No appointments yet. When you book, they show here with the date, time, and what you wrote.</p>
        </section>
    </div>
@endsection
