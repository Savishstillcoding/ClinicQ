@extends('layouts.app', ['title' => 'My page'])

@section('content')
    <div class="wrap patient">
        <h1 class="page-title">Hello, {{ \Illuminate\Support\Str::words(auth()->user()->name, 1, '') }}</h1>

        @if ($upcoming)
            <x-month-calendar :month="$upcoming->starts_at" :circled="[$upcoming->starts_at->toDateString() => 'your check-up at '.$upcoming->starts_at->format('g:i A')]" class="patient-calendar">
                Your check-up day is circled in red.
            </x-month-calendar>

            <section class="booking" aria-labelledby="booking-heading">
                <h2 id="booking-heading" class="booking-label">Your next check-up</h2>
                <p class="booking-when">
                    <span class="booking-day">{{ $upcoming->starts_at->format('l, F j') }}</span>
                    <span class="booking-time">{{ $upcoming->starts_at->format('g:i A') }}</span>
                </p>
                @if ($upcoming->reason)
                    <p class="booking-reason"><strong>You wrote:</strong> {{ $upcoming->reason }}</p>
                @endif
                <p class="booking-note">Please arrive 15 minutes early. You get your queue number when you check in at the clinic.</p>
                <form method="POST" action="{{ route('patient.appointments.cancel', $upcoming) }}" class="booking-cancel"
                      data-confirm="Cancel your check-up on {{ $upcoming->whenLabel() }}?">
                    @csrf
                    <button type="submit" class="button button-secondary">Cancel this check-up</button>
                </form>
            </section>
        @else
            <x-month-calendar :month="now()" class="patient-calendar">
                When you book, your day is circled in red.
            </x-month-calendar>

            <a href="{{ route('patient.book') }}" class="button button-primary button-large button-full">Book a check-up</a>
            <p class="fine-print">Monday to Friday, from tomorrow up to two weeks ahead.</p>
        @endif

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

        <section aria-labelledby="appointments-heading">
            <h2 id="appointments-heading" class="section-heading">Past and cancelled</h2>
            @if ($history->isEmpty())
                <p class="empty">Nothing here yet. Your past check-ups and cancelled bookings show here.</p>
            @else
                <ul class="history">
                    @foreach ($history as $appointment)
                        <li @class(['is-cancelled' => $appointment->status === \App\Enums\AppointmentStatus::Cancelled])>
                            <span class="history-when">{{ $appointment->starts_at->format('D, M j, Y · g:i A') }}</span>
                            <span class="history-status">
                                @if ($appointment->status === \App\Enums\AppointmentStatus::Cancelled)
                                    Cancelled
                                @else
                                    {{ $appointment->starts_at->isPast() ? 'Past' : 'Booked' }}
                                @endif
                            </span>
                            @if ($appointment->reason)
                                <span class="history-reason">{{ $appointment->reason }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
