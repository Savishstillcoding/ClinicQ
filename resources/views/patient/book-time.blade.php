@extends('layouts.app', ['title' => 'Book: pick a time'])

@section('content')
    <div class="wrap patient">
        <h1 class="page-title">{{ $day->format('l, F j') }}</h1>
        <p class="lead">Pick a time. Each check-up takes about {{ config('clinic.slot_minutes') }} minutes.</p>

        @include('partials.errors')

        @if (! $morning && ! $afternoon)
            <p class="empty">This day is full. <a href="{{ route('patient.book') }}">Pick another day</a>.</p>
        @else
            <form method="POST" action="{{ route('patient.book.review') }}" class="form" novalidate>
                @csrf
                <input type="hidden" name="date" value="{{ $day->toDateString() }}">

                @foreach (['Morning' => $morning, 'Afternoon' => $afternoon] as $part => $times)
                    @if ($times)
                        <fieldset class="slots" @error('time') aria-describedby="time-error" @enderror>
                            <legend>{{ $part }}</legend>
                            <div class="slot-grid">
                                @foreach ($times as $time)
                                    <label class="slot">
                                        <input type="radio" name="time" value="{{ $time }}" @checked(old('time', $draft['time'] ?? null) === $time) required>
                                        <span>{{ \Illuminate\Support\Carbon::createFromFormat('H:i', $time)->format('g:i A') }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif
                @endforeach
                @error('time')<p class="field-error" id="time-error">{{ $message }}</p>@enderror

                <div class="field">
                    <label for="reason">What is the check-up for? <span class="optional">(optional)</span></label>
                    <p class="hint" id="reason-hint">Example: fever since Monday, or a blood pressure check. The clinic reads this before you arrive.</p>
                    <textarea id="reason" name="reason" rows="3" maxlength="255"
                              aria-describedby="reason-hint @error('reason') reason-error @enderror"
                              @error('reason') aria-invalid="true" @enderror>{{ old('reason', $draft['reason'] ?? '') }}</textarea>
                    @error('reason')<p class="field-error" id="reason-error">{{ $message }}</p>@enderror
                </div>

                <button type="submit" class="button button-primary button-large button-full">Next: check the details</button>
                <p class="fine-print">Nothing is booked yet. You will see everything on the next page before you confirm.</p>
            </form>
        @endif

        <p class="switch"><a href="{{ route('patient.book') }}">Pick a different day</a></p>
    </div>
@endsection
