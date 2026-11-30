{{--
    A real month calendar, styled like the drugstore wall calendar.
    Usage: <x-month-calendar :month="now()" :circled="['2026-12-02' => 'Your check-up']" />
      month   any date inside the month to show
      circled dates (Y-m-d) to ring in red, with a short label for screen readers
    Philippine holidays (App\Support\PhilippineHolidays) are printed in red, as on a wall calendar.
--}}
@props(['month' => null, 'circled' => []])

@php
    $month = \Illuminate\Support\Carbon::parse($month ?? now())->startOfMonth();
    $today = now()->toDateString();
    $start = $month->copy()->startOfWeek(\Carbon\CarbonInterface::SUNDAY);
    $end = $month->copy()->endOfMonth()->endOfWeek(\Carbon\CarbonInterface::SATURDAY);
    $weeks = collect(\Carbon\CarbonPeriod::create($start, $end))->chunk(7);
@endphp

<figure {{ $attributes->class('calendar') }}>
    <table>
        <caption>
            <span class="calendar-title">
                <span class="calendar-month">{{ $month->format('F') }}</span>
                <span class="calendar-year">{{ $month->format('Y') }}</span>
            </span>
        </caption>
        <thead>
            <tr>
                @foreach (['Sun' => 'Sunday', 'Mon' => 'Monday', 'Tue' => 'Tuesday', 'Wed' => 'Wednesday', 'Thu' => 'Thursday', 'Fri' => 'Friday', 'Sat' => 'Saturday'] as $short => $long)
                    <th scope="col"><abbr title="{{ $long }}">{{ $short }}</abbr></th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($weeks as $week)
                <tr>
                    @foreach ($week as $day)
                        @php
                            $date = $day->toDateString();
                            $label = $circled[$date] ?? null;
                            $holiday = \App\Support\PhilippineHolidays::nameFor($day);
                        @endphp
                        <td @class([
                                'is-sunday' => $day->isSunday(),
                                'is-holiday' => $holiday,
                                'is-other' => ! $day->isSameMonth($month),
                                'is-today' => $date === $today,
                                'is-circled' => $label,
                            ])
                            @if ($date === $today) aria-current="date" @endif>
                            <span class="calendar-day">{{ $day->day }}@if ($label)
                                {{-- Ballpen loop around the numeral, allowed to run past the cell edges: open, tilted, overshooting its start. --}}
                                <svg class="calendar-ring" viewBox="0 0 60 60" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                                    <path d="M47 8C36 1 12 3 5 20c-6 15 2 33 24 35 19 2 29-10 28-26C56 15 46 5 30 4 22 4 15 7 11 11" pathLength="100"/>
                                </svg>@endif</span>
                            @if ($holiday && $day->isSameMonth($month))<span class="calendar-holiday"><span class="visually-hidden">, </span>{{ $holiday }}</span>@endif
                            @if ($date === $today)<span class="visually-hidden">, today</span>@endif
                            @if ($label)<span class="visually-hidden">, {{ $label }}</span>@endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    <figcaption>
        <span class="calendar-key"><span class="calendar-key-red">Red</span>: Sundays and holidays.</span>
        {{ $slot }}
    </figcaption>
</figure>
