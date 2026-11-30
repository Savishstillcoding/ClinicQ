@extends('layouts.app', ['title' => 'Book: pick a day'])

@section('content')
    <div class="wrap patient">
        <h1 class="page-title">Pick a day</h1>
        <p class="lead">Check-ups are Monday to Friday, closed on holidays. You can book from tomorrow up to two weeks ahead.</p>

        @if ($days->isEmpty())
            <p class="empty">No days are open in the next two weeks. Please check again tomorrow, or ask at the clinic.</p>
        @else
            <ol class="day-list">
                @foreach ($days as $day)
                    @php($free = $freeCounts[$day->toDateString()] ?? 0)
                    {{-- A full day is plain text, not a link: nothing to pick there. --}}
                    @php($tag = $free > 0 ? 'a' : 'span')
                    <li>
                        <{{ $tag }} @if ($free > 0) href="{{ route('patient.book', ['date' => $day->toDateString()]) }}" @endif
                            @class(['day-row', 'is-full' => $free === 0])>
                            <span class="day-num">{{ $day->day }}</span>
                            <span class="day-name">{{ $day->format('l') }}<span class="day-month">{{ $day->format('F Y') }}</span></span>
                            <span class="day-free">{{ match (true) { $free === 0 => 'Full', $free === 1 => '1 time left', default => $free.' times free' } }}</span>
                        </{{ $tag }}>
                    </li>
                @endforeach
            </ol>
        @endif

        <p class="switch"><a href="{{ route('patient.dashboard') }}">Back to my page</a></p>
    </div>
@endsection
