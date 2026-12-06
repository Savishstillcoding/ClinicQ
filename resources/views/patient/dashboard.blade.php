@extends('layouts.app', ['title' => 'My page'])

@section('content')
    <div class="wrap patient">
        <h1 class="page-title">Hello, {{ \Illuminate\Support\Str::words(auth()->user()->name, 1, '') }}</h1>

        {{-- Checked in today: the ticket is the most important thing, so it goes first. --}}
        @if ($queue['mine'])
            @include('patient.partials.ticket')
        @endif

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

        @unless ($queue['mine'])
            @include('patient.partials.ticket')
        @endunless

        @if (\App\Support\Telegram::isConfigured())
            <section class="telegram" aria-labelledby="telegram-heading">
                <h2 id="telegram-heading" class="section-heading">Messages on Telegram</h2>
                @if (auth()->user()->telegram_chat_id)
                    <p><strong>Connected.</strong> We message you on Telegram when you book, the day before your check-up, and when your number is coming up.</p>
                    <form method="POST" action="{{ route('patient.telegram.disconnect') }}" data-confirm="Stop getting ClinicQ messages on Telegram?">
                        @csrf
                        <button type="submit" class="button button-secondary">Disconnect Telegram</button>
                    </form>
                @else
                    <p>Get a reminder the day before your check-up, and a message when your number is coming up, so you can wait outside.</p>
                    <form method="POST" action="{{ route('patient.telegram.connect') }}">
                        @csrf
                        <button type="submit" class="button button-secondary button-full">Connect Telegram</button>
                    </form>
                    <p class="fine-print">Telegram opens. Press <strong>Start</strong> there, then come back to this page. Free, and you can stop any time.</p>
                @endif
            </section>
        @endif

        <section aria-labelledby="appointments-heading">
            <h2 id="appointments-heading" class="section-heading">Earlier bookings</h2>
            @if ($history->isEmpty())
                <p class="empty">Nothing here yet. Your past visits and cancelled bookings show here.</p>
            @else
                <ul class="history">
                    @foreach ($history as $appointment)
                        <li @class(['is-cancelled' => $appointment->status === \App\Enums\AppointmentStatus::Cancelled])>
                            <span class="history-when">{{ $appointment->starts_at->format('D, M j, Y · g:i A') }}</span>
                            <span class="history-status">
                                @if ($appointment->status === \App\Enums\AppointmentStatus::Booked)
                                    {{ $appointment->starts_at->isPast() ? 'Past' : 'Booked' }}
                                @else
                                    {{ $appointment->status->label() }}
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
