@extends('layouts.app', ['title' => 'Move a booking: pick a day'])

@section('content')
    <div class="wrap patient">
        <h1 class="page-title">Move to which day?</h1>
        @include('staff.partials.moving')

        @if ($days->isEmpty())
            <p class="empty">No days are open in the next two weeks.</p>
        @else
            <ol class="day-list">
                @foreach ($days as $day)
                    @php($free = $freeCounts[$day->toDateString()] ?? 0)
                    @php($tag = $free > 0 ? 'a' : 'span')
                    <li>
                        <{{ $tag }} @if ($free > 0) href="{{ route('staff.appointments.move', [$appointment, 'date' => $day->toDateString()]) }}" @endif
                            @class(['day-row', 'is-full' => $free === 0])>
                            <span class="day-num">{{ $day->day }}</span>
                            <span class="day-name">{{ $day->isToday() ? 'Today' : $day->format('l') }}<span class="day-month">{{ $day->format('F Y') }}</span></span>
                            <span class="day-free">{{ match (true) { $free === 0 => 'Full', $free === 1 => '1 time left', default => $free.' times free' } }}</span>
                        </{{ $tag }}>
                    </li>
                @endforeach
            </ol>
        @endif

        <p class="switch"><a href="{{ route('staff.dashboard') }}">Keep it as it is</a></p>
    </div>
@endsection
