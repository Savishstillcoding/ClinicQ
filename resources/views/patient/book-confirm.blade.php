@extends('layouts.app', ['title' => 'Book: check and confirm'])

@section('content')
    <div class="wrap patient">
        <h1 class="page-title">Is this correct?</h1>
        <p class="lead">Nothing is booked yet. Check everything, then press Confirm.</p>

        <div class="booking review">
            <div class="booking-when">
                <span class="booking-day">{{ $startsAt->format('D, M j') }}</span>
                <span class="booking-time">{{ $startsAt->format('g:i A') }}</span>
            </div>

            <dl class="review-list">
                <div><dt>Name</dt><dd>{{ $user->name }}</dd></div>
                <div><dt>Mobile</dt><dd>{{ $user->phone ?: 'Not given' }}</dd></div>
                <div><dt>Email</dt><dd>{{ $user->email }}</dd></div>
                <div><dt>Date</dt><dd>{{ $startsAt->format('l, F j, Y') }}</dd></div>
                <div><dt>Time</dt><dd>{{ $startsAt->format('g:i A') }}, about {{ config('clinic.slot_minutes') }} minutes</dd></div>
                <div><dt>How you feel</dt><dd>{{ $draft['reason'] ?: 'Not given' }}</dd></div>
            </dl>
        </div>

        <form method="POST" action="{{ route('patient.appointments.store') }}" class="form">
            @csrf
            <input type="hidden" name="date" value="{{ $draft['date'] }}">
            <input type="hidden" name="time" value="{{ $draft['time'] }}">
            <input type="hidden" name="reason" value="{{ $draft['reason'] }}">
            <button type="submit" class="button button-primary button-large button-full">Confirm booking</button>
        </form>

        <p class="review-actions">
            <a class="button button-secondary button-full" href="{{ route('patient.book', ['date' => $draft['date']]) }}">Go back and change something</a>
        </p>
        <p class="switch"><a href="{{ route('patient.book') }}">Pick a different day</a></p>
    </div>
@endsection
