<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#00843d">
    <meta name="robots" content="noindex">
    <title>Now serving · ClinicQ</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('fonts/archivo-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=18">
</head>
{{-- The waiting-room screen: put it on a TV or a spare laptop in full screen (F11).
     Numbers only, never names, because everyone in the room can see it.
     public/js/app.js asks /board.json for the latest numbers every 5 seconds. --}}
<body class="board" data-live-board="{{ route('board.data') }}">
    <header class="board-band">
        <span class="brand-name">ClinicQ</span>
        <span class="board-date">{{ now()->format('l, F j') }}</span>
    </header>

    <main class="board-main">
        <section class="board-serving" aria-labelledby="board-serving-heading">
            <h1 id="board-serving-heading" class="board-label">Now serving</h1>
            <p class="board-number" data-board-serving data-roll-pad="3" aria-live="polite">{{ $serving ? \App\Models\QueueEntry::pad($serving) : '---' }}</p>
        </section>

        <section class="board-next" aria-labelledby="board-next-heading">
            <h2 id="board-next-heading" class="board-label">Next</h2>
            <ol class="board-next-list" data-board-next>
                @forelse ($next as $number)
                    <li>{{ \App\Models\QueueEntry::pad($number) }}</li>
                @empty
                    <li class="is-empty">No one waiting</li>
                @endforelse
            </ol>
        </section>
    </main>

    <footer class="board-foot">Please wait for your number. If you missed it, tell the front desk.</footer>

    <script src="{{ asset('js/app.js') }}?v=18" defer></script>
</body>
</html>
