@extends('layouts.app', ['title' => 'Move a booking: pick a time'])

@section('content')
    <div class="wrap patient">
        <h1 class="page-title">{{ $day->isToday() ? 'Today, ' : '' }}{{ $day->format('l, F j') }}</h1>
        @include('staff.partials.moving')
        @include('partials.errors')

        @if (! $morning && ! $afternoon)
            <p class="empty">No free times left on this day.</p>
        @else
            <form method="POST" action="{{ route('staff.appointments.move.update', $appointment) }}" class="form" novalidate>
                @csrf
                <input type="hidden" name="date" value="{{ $day->toDateString() }}">

                @foreach (['Morning' => $morning, 'Afternoon' => $afternoon] as $part => $times)
                    @if ($times)
                        <fieldset class="slots" @error('time') aria-describedby="time-error" @enderror>
                            <legend>{{ $part }}</legend>
                            <div class="slot-grid">
                                @foreach ($times as $time)
                                    <label class="slot">
                                        <input type="radio" name="time" value="{{ $time }}" required>
                                        <span>{{ \Illuminate\Support\Carbon::createFromFormat('H:i', $time)->format('g:i A') }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif
                @endforeach
                @error('time')<p class="field-error" id="time-error">{{ $message }}</p>@enderror

                <button type="submit" class="button button-primary button-large button-full">Move to this time</button>
                <p class="fine-print">The old time becomes free for other patients.</p>
            </form>
        @endif

        <p class="switch"><a href="{{ route('staff.appointments.move', $appointment) }}">Pick a different day</a></p>
        <p class="switch"><a href="{{ route('staff.dashboard') }}">Keep it as it is</a></p>
    </div>
@endsection
