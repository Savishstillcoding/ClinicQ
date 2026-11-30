{{--
    Today's line, from the patient's side. $queue comes from Patient\QueueController::state().
    While the patient is in line, public/js/app.js asks /my/queue.json every 5 seconds and
    rolls the numbers to their new values, so the patient never has to reload.
--}}
@php
    $pad = fn (?int $n) => $n ? \App\Models\QueueEntry::pad($n) : null;
    $mine = $queue['mine'];
    $close = $mine && ($mine['status'] === 'serving' || ($mine['ahead'] !== null && $mine['ahead'] <= \App\Support\ClinicQueue::COMING_UP));
@endphp
<section @class(['ticket', 'is-close' => $close])
         aria-labelledby="ticket-heading"
         @if ($mine && in_array($mine['status'], ['waiting', 'serving'], true)) data-live-ticket="{{ route('patient.queue.data') }}" @endif>
    <h2 id="ticket-heading" class="visually-hidden">Today's line</h2>
    <div class="ticket-cell">
        <span class="ticket-label">Now serving</span>
        <span @class(['ticket-number', 'is-empty' => ! $queue['serving']]) data-ticket-serving data-roll-pad="3">{{ $pad($queue['serving']) ?? 'None yet' }}</span>
    </div>
    <div class="ticket-cell ticket-cell-you">
        <span class="ticket-label">Your number</span>
        <span @class(['ticket-number', 'is-empty' => ! $mine]) data-ticket-mine>{{ $pad($mine['number'] ?? null) ?? 'None yet' }}</span>
    </div>
    <p class="ticket-note" data-ticket-message aria-live="polite">{{ $mine['message'] ?? 'You get a number when you arrive at the clinic on your booked day.' }}</p>
</section>
