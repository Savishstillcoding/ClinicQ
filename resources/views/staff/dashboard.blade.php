@extends('layouts.app', ['title' => 'Staff'])

@section('content')
    <div class="wrap staff">
        <header class="staff-head">
            <div class="tearoff" aria-hidden="true">
                <span class="tearoff-weekday @if (now()->isSunday()) is-sunday @endif">{{ now()->format('l') }}</span>
                <span class="tearoff-day">{{ now()->day }}</span>
                <span class="tearoff-month">{{ now()->format('F Y') }}</span>
            </div>
            <div>
                <h1 class="page-title">Today's line</h1>
                <p class="lead">{{ now()->format('l, F j, Y') }}</p>
            </div>
        </header>

        <dl class="counts">
            <div><dt>Waiting</dt><dd>0</dd></div>
            <div><dt>Skipped</dt><dd>0</dd></div>
            <div><dt>Done</dt><dd>0</dd></div>
            <div><dt>Total today</dt><dd>0</dd></div>
        </dl>

        <div class="staff-grid">
            <section class="serving" aria-labelledby="serving-heading">
                <h2 id="serving-heading" class="section-heading">Now serving</h2>
                <p class="serving-number is-empty">None yet</p>
                <p class="serving-name">No one has been called yet.</p>
                <div class="serving-actions">
                    <button type="button" class="button button-primary button-large" disabled>Call next</button>
                    <button type="button" class="button button-secondary button-large" disabled>Skip</button>
                </div>
                <p class="fine-print">Not available yet. The live queue opens in the next update.</p>
            </section>

            <section aria-labelledby="line-heading">
                <h2 id="line-heading" class="section-heading">Waiting list</h2>
                <div class="table-scroll">
                <table class="ledger">
                    <thead>
                        <tr>
                            <th scope="col">No.</th>
                            <th scope="col">Patient</th>
                            <th scope="col">Booked</th>
                            <th scope="col">How they feel</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="5" class="ledger-empty">No one is in line yet. Patients appear here when they check in.</td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </section>
        </div>

        <section aria-labelledby="bookings-heading">
            <h2 id="bookings-heading" class="section-heading">
                Bookings{{ $day->isToday() ? ' today' : '' }}<span class="bookings-date">{{ $day->format('l, F j') }}</span>
            </h2>

            <nav class="day-nav" aria-label="Choose a day">
                <a href="{{ route('staff.dashboard', ['date' => $day->copy()->subDay()->toDateString()]) }}">Previous day</a>
                @unless ($day->isToday())
                    <a href="{{ route('staff.dashboard') }}">Today</a>
                @endunless
                <a href="{{ route('staff.dashboard', ['date' => $day->copy()->addDay()->toDateString()]) }}">Next day</a>
            </nav>

            <div class="table-scroll">
            <table class="ledger">
                <caption class="visually-hidden">Booked check-ups on {{ $day->format('l, F j, Y') }}</caption>
                <thead>
                    <tr>
                        <th scope="col">Time</th>
                        <th scope="col">Patient</th>
                        <th scope="col">Mobile</th>
                        <th scope="col">What it's for</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        <tr>
                            <td class="ledger-time">{{ $booking->starts_at->format('g:i A') }}</td>
                            <td>{{ $booking->user->name }}</td>
                            <td>
                                @if ($booking->user->phone)
                                    <a href="tel:{{ $booking->user->phone }}">{{ $booking->user->phone }}</a>
                                @else
                                    Not given
                                @endif
                            </td>
                            <td>{{ $booking->reason ?: 'Not given' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="ledger-empty">No check-ups booked for this day.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </section>
    </div>
@endsection
