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

        {{-- data-live-region: public/js/app.js re-fetches this page every 5 seconds and swaps these in. --}}
        <dl class="counts" data-live-region="counts">
            <div><dt>Waiting</dt><dd>{{ $counts['waiting'] }}</dd></div>
            <div><dt>Skipped</dt><dd>{{ $counts['skipped'] }}</dd></div>
            <div><dt>Done</dt><dd>{{ $counts['done'] }}</dd></div>
            <div><dt>Total today</dt><dd>{{ $counts['total'] }}</dd></div>
        </dl>

        <div class="staff-grid">
            <div>
                <section class="serving" aria-labelledby="serving-heading" data-live-region="serving">
                    <h2 id="serving-heading" class="section-heading">Now serving</h2>
                    @if ($serving)
                        <p class="serving-number">{{ $serving->label() }}</p>
                        <p class="serving-name">
                            <strong>{{ $serving->name }}</strong>
                            @if ($serving->reason)<br>{{ $serving->reason }}@endif
                        </p>
                    @else
                        <p class="serving-number is-empty">None yet</p>
                        <p class="serving-name">{{ $line->isEmpty() ? 'No one is waiting.' : 'Press Call next to call the first number.' }}</p>
                    @endif

                    <div class="serving-actions">
                        <form method="POST" action="{{ route('staff.queue.call-next') }}">
                            @csrf
                            <button type="submit" class="button button-primary button-large button-full"
                                    @disabled(! $serving && $line->isEmpty())>Call next</button>
                        </form>
                        <form method="POST" action="{{ route('staff.queue.skip') }}">
                            @csrf
                            <button type="submit" class="button button-secondary button-large button-full" @disabled(! $serving)>Skip</button>
                        </form>
                    </div>
                    <p class="fine-print">Call next marks the current patient done and calls the next number. Skip is for a number that does not come in: they move to Skipped, where you can recall them.</p>
                </section>

                <section aria-labelledby="walkin-heading">
                    <h2 id="walkin-heading" class="section-heading">Add a walk-in</h2>
                    @include('partials.errors')
                    <form method="POST" action="{{ route('staff.queue.walk-in') }}" class="form walkin" novalidate>
                        @csrf
                        <div class="field">
                            <label for="walkin-name">Name</label>
                            <input id="walkin-name" name="name" type="text" value="{{ old('name') }}" maxlength="100" required autocomplete="off"
                                   @error('name') aria-invalid="true" aria-describedby="walkin-name-error" @enderror>
                            @error('name')<p class="field-error" id="walkin-name-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="field">
                            <label for="walkin-reason">What it's for <span class="optional">(optional)</span></label>
                            <input id="walkin-reason" name="reason" type="text" value="{{ old('reason') }}" maxlength="255" autocomplete="off">
                        </div>
                        <button type="submit" class="button button-secondary button-full">Give them a number</button>
                    </form>
                </section>

                <p class="board-link"><a href="{{ route('board') }}" target="_blank" rel="noopener">Open the waiting-room screen</a> (new tab, for a TV or spare laptop)</p>
            </div>

            <div>
                <section aria-labelledby="line-heading" data-live-region="line">
                    <h2 id="line-heading" class="section-heading">Waiting list</h2>
                    <div class="table-scroll">
                        <table class="ledger">
                            <caption class="visually-hidden">Waiting, in the order they will be called</caption>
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
                                @forelse ($line as $entry)
                                    <tr @class(['is-next' => $loop->first])>
                                        <td class="ledger-number">{{ $entry->label() }}</td>
                                        <td>{{ $entry->name }}</td>
                                        <td class="ledger-time">{{ $entry->appointment?->starts_at->format('g:i A') ?? 'Walk-in' }}</td>
                                        <td>{{ $entry->reason ?: 'Not given' }}</td>
                                        <td>{{ $loop->first ? 'Next' : ($entry->recalled_at ? 'Recalled' : 'Waiting') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="ledger-empty">No one is in line. Check in a booking below, or add a walk-in.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <div data-live-region="skipped">
                    @if ($skipped->isNotEmpty())
                        <section aria-labelledby="skipped-heading">
                            <h2 id="skipped-heading" class="section-heading">Skipped</h2>
                            <ul class="skipped">
                                @foreach ($skipped as $entry)
                                    <li>
                                        <span class="ledger-number">{{ $entry->label() }}</span>
                                        <span>{{ $entry->name }}</span>
                                        <form method="POST" action="{{ route('staff.queue.recall', $entry) }}">
                                            @csrf
                                            <button type="submit" class="button button-secondary">Recall to front<span class="visually-hidden">: {{ $entry->label() }} {{ $entry->name }}</span></button>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                </div>
            </div>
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

            <div class="table-scroll" data-live-region="bookings">
            <table class="ledger">
                <caption class="visually-hidden">Booked check-ups on {{ $day->format('l, F j, Y') }}</caption>
                <thead>
                    <tr>
                        <th scope="col">Time</th>
                        <th scope="col">Patient</th>
                        <th scope="col">Mobile</th>
                        <th scope="col">What it's for</th>
                        <th scope="col">Arrived</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        <tr>
                            <td class="ledger-time">
                                {{ $booking->starts_at->format('g:i A') }}
                                @unless ($booking->queueEntry)
                                    <a class="move-link" href="{{ route('staff.appointments.move', $booking) }}">Move<span class="visually-hidden">: {{ $booking->user->name }}</span></a>
                                @endunless
                            </td>
                            <td>{{ $booking->user->name }}</td>
                            <td>
                                @if ($booking->user->phone)
                                    <a href="tel:{{ $booking->user->phone }}">{{ $booking->user->phone }}</a>
                                @else
                                    Not given
                                @endif
                            </td>
                            <td>{{ $booking->reason ?: 'Not given' }}</td>
                            <td>
                                @if ($booking->queueEntry)
                                    <span class="arrived">No. {{ $booking->queueEntry->label() }}</span>
                                @elseif ($day->isToday())
                                    <form method="POST" action="{{ route('staff.queue.check-in', $booking) }}">
                                        @csrf
                                        <button type="submit" class="button button-primary">Check in<span class="visually-hidden">: {{ $booking->user->name }}</span></button>
                                    </form>
                                @elseif ($booking->isMissed())
                                    Missed
                                @else
                                    Not yet
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="ledger-empty">No check-ups booked for this day.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </section>
    </div>
@endsection
